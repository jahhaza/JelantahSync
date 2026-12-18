"""Optimasi rute kolektor (PRD 8.2 / FR-60).

Kontrak beku:
  POST /routes/optimize
  request:  {"depot":{"lat","lng"},"vehicle_capacity_l":N,"stops":[{"id","lat","lng","load_l"}],"baseline":"sequential"}
  response: {"order":[id],"distance_m":N,"baseline_distance_m":N,"saving_pct":N,
             "matrix_source":"osrm|haversine|mixed","trips":[{"id","stops":[id]}],"unassigned":[id]}

  CVRP OR-Tools. Matriks OSRM publik (timeout 5s); sel null / gagal -> haversine x1.3.
  Stop dengan muatan > kapasitas -> unassigned. Trips dibagi agar muatan <= kapasitas.
  saving_pct = 0 bila baseline 0. Fallback nearest-neighbor bila solver gagal.
"""

from __future__ import annotations

import math

import httpx
from ortools.constraint_solver import routing_enums_pb2
from ortools.constraint_solver import pywrapcp

DEFAULT_DEPOT = {"lat": -7.2575, "lng": 112.7521}
DEFAULT_CAPACITY_L = 200.0
OSRM_TIMEOUT = 5.0
HAVERSINE_FACTOR = 1.3
SOLVER_TIME_LIMIT_S = 10


def haversine_m(lat1, lon1, lat2, lon2):
    R = 6371000.0
    p1, p2 = math.radians(lat1), math.radians(lat2)
    dp = math.radians(lat2 - lat1)
    dl = math.radians(lon2 - lon1)
    a = math.sin(dp / 2) ** 2 + math.cos(p1) * math.cos(p2) * math.sin(dl / 2) ** 2
    return 2 * R * math.asin(math.sqrt(a))


def _osrm_matrix(points):
    """points: list[(lat, lng]). Matriks meter (sel mungkin None) atau None jika gagal total."""
    if not points:
        return None
    coords = ";".join(f"{lon:.6f},{lat:.6f}" for lat, lon in points)
    url = f"https://router.project-osrm.org/table/v1/driving/{coords}"
    try:
        with httpx.Client(timeout=OSRM_TIMEOUT) as client:
            resp = client.get(url, params={"annotations": "distance"})
        if resp.status_code != 200:
            return None
        data = resp.json()
        if data.get("code") != "Ok":
            return None
        matrix = data.get("distances")
        if not matrix or len(matrix) != len(points):
            return None
        out = []
        for row in matrix:
            if not row or len(row) != len(points):
                return None
            out.append([None if c is None else float(c) for c in row])
        return out
    except Exception:
        return None


def _haversine_m(lat1, lon1, lat2, lon2):
    return haversine_m(lat1, lon1, lat2, lon2) * HAVERSINE_FACTOR


def _haversine_matrix(points):
    n = len(points)
    return [
        [haversine_m(*points[i], *points[j]) * HAVERSINE_FACTOR for j in range(n)]
        for i in range(n)
    ]


def _build_matrix(points):
    """(matrix, matrix_source). Sel null OSRM diisi haversine x1.3; mixed bila ada penggantian."""
    osrm_matrix = _osrm_matrix(points)
    if osrm_matrix is None:
        return _haversine_matrix(points), "haversine"
    n = len(points)
    mixed = False
    for i in range(n):
        for j in range(n):
            if osrm_matrix[i][j] is None:
                mixed = True
                osrm_matrix[i][j] = haversine_m(*points[i], *points[j])
    if mixed:
        return osrm_matrix, "mixed"
    return osrm_matrix, "osrm"


def _nearest_neighbor(points, matrix, capacity, demands, assigned):
    """Fallback: gabungkan stop ke trip secepat mungkin muatan <= kapasitas."""
    n = len(assigned)
    unvisited = set(range(n))
    trips = []
    order = []
    dist = 0.0
    trip_idx = 0
    while unvisited:
        trip_idx += 1
        load = 0
        cur = 0  # depot index
        route_stops = []
        route_dist = 0.0
        progressed = True
        while progressed and unvisited:
            progressed = False
            best = None
            best_d = None
            for j in unvisited:
                if load + demands[j] > capacity:
                    continue
                d = matrix[cur][j]
                if best_d is None or d < best_d:
                    best = j
                    best_d = d
            if best is None:
                break
            j = best
            route_dist += best_d
            load += demands[j]
            route_stops.append(j)
            dist += best_d
            cur = j
            unvisited.remove(j)
            progressed = True
        # kembali ke depot
        if route_stops:
            route_dist += matrix[cur][0]
            dist += matrix[cur][0]
        stop_ids = [assigned[j]["id"] for j in route_stops]
        if stop_ids:
            trips.append({"id": f"trip-{trip_idx}", "stops": stop_ids})
            order.extend(stop_ids)
    return trips, order, dist


def solve(depot, vehicle_capacity_l, stops, baseline="sequential"):
    depot_lat = float(depot.get("lat", DEFAULT_DEPOT["lat"]))
    depot_lng = float(depot.get("lng", DEFAULT_DEPOT["lng"]))
    capacity = float(vehicle_capacity_l or DEFAULT_CAPACITY_L)

    points = [(depot_lat, depot_lng)] + [(float(s["lat"]), float(s["lng"])) for s in stops]
    matrix, matrix_source = _build_matrix(points)

    # Pisahkan stop yang melebihi kapasitas -> unassigned
    unassigned = []
    assigned = []
    for s in stops:
        if float(s.get("load_l", 0) or 0) > capacity:
            unassigned.append(s["id"])
        else:
            assigned.append(s)

    n = len(assigned)
    demands = [0] + [int(float(s.get("load_l", 0) or 0)) for s in assigned]
    total_load = sum(demands[1:])
    num_vehicles = max(1, math.ceil(total_load / capacity)) if assigned else 0

    trips = []
    order = []
    distance_m = 0.0

    if assigned and num_vehicles > 0:
        manager = pywrapcp.RoutingIndexManager(n + 1, num_vehicles, 0)
        routing = pywrapcp.RoutingModel(manager)

        def dist_cb(from_idx, to_idx):
            return int(matrix[manager.IndexToNode(from_idx)][manager.IndexToNode(to_idx)])

        transit_cb = routing.RegisterTransitCallback(dist_cb)
        routing.SetArcCostEvaluatorOfAllVehicles(transit_cb)

        def demand_cb(from_idx):
            return demands[manager.IndexToNode(from_idx)]

        demand_cb_idx = routing.RegisterUnaryTransitCallback(demand_cb)
        capacity_int = int(capacity)
        routing.AddDimensionWithVehicleCapacity(
            demand_cb_idx, 0, [capacity_int] * num_vehicles, True, "capacity"
        )

        params = pywrapcp.DefaultRoutingSearchParameters()
        params.first_solution_strategy = (
            routing_enums_pb2.FirstSolutionStrategy.PATH_CHEAPEST_ARC
        )
        params.local_search_metaheuristic = routing_enums_pb2.LocalSearchMetaheuristic.GUIDED_LOCAL_SEARCH
        params.time_limit.FromSeconds(SOLVER_TIME_LIMIT_S)

        solution = routing.SolveWithParameters(params)
        if solution:
            for v in range(num_vehicles):
                idx = routing.Start(v)
                cur = 0
                route_dist = 0.0
                stop_nodes = []
                while not routing.IsEnd(idx):
                    node = manager.IndexToNode(idx)
                    nxt = solution.Value(routing.NextVar(idx))
                    if not routing.IsEnd(nxt):
                        route_dist += matrix[node][manager.IndexToNode(nxt)]
                    if node != 0:
                        stop_nodes.append(node)
                    idx = nxt
                if stop_nodes:
                    dist_back = matrix[stop_nodes[-1]][0]
                    route_dist += dist_back
                    distance_m += route_dist
                    stop_ids = [assigned[node - 1]["id"] for node in stop_nodes]
                    trips.append({"id": f"trip-{v + 1}", "stops": stop_ids})
                    order.extend(stop_ids)
        else:
            trips, order, distance_m = _nearest_neighbor(
                points, matrix, capacity, demands, assigned
            )

    # Jarak baseline (sequential): depot -> s1 -> ... -> sn -> depot
    baseline_distance_m = 0.0
    seq_order = [s["id"] for s in assigned]
    cur = 0
    for j in range(n):
        baseline_distance_m += matrix[cur][j + 1]
        cur = j + 1
    if n:
        baseline_distance_m += matrix[cur][0]

    if baseline_distance_m > 0:
        saving_pct = round((baseline_distance_m - distance_m) / baseline_distance_m * 100.0, 2)
    else:
        saving_pct = 0.0

    return {
        "order": order,
        "distance_m": round(distance_m, 2),
        "baseline_distance_m": round(baseline_distance_m, 2),
        "saving_pct": saving_pct,
        "matrix_source": matrix_source,
        "trips": trips,
        "unassigned": unassigned,
    }
