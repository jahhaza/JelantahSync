// Logika murni firmware: tidak menyentuh pin, jadi bisa diuji di laptop (firmware/test_logic.cpp).
// Bentuk data mengikuti docs/device-api-v1.yaml.
#pragma once
#include <ArduinoJson.h>
#include <cmath>
#include <time.h>

#include <algorithm>
#include <string>
#include <vector>

const int WATER_RAW_MIN = 1000;  // ADC 0-4095, asumsi. Kalibrasi dengan sensor air asli.
const int QUALITY_MIN = 71;
const double TANK_FULL_PCT = 90;
const double TANK_EMPTY_PCT = 10;

struct CardEntry {
  std::string uidHash;
  bool collector;
};

struct Config {
  int version = 0;
  std::vector<CardEntry> cards;
  double pointsPerKg = 10;
  double maxDepositMl = 5000;
  double densityMin = 0.89;
  double densityMax = 0.94;
};

struct Decision {
  bool accepted;
  const char* reason;  // nullptr: kontrak v1 belum punya kode untuk mutu rendah
};

inline double oneDecimal(double v) { return round(v * 10) / 10; }
inline double threeDecimals(double v) { return round(v * 1000) / 1000; }

// Rumus yang sama dengan EventRecorder::levelPct di server.
inline double fillPct(double distanceCm, double tankHeightCm) {
  return std::max(0.0, std::min(100.0, (tankHeightCm - distanceCm) / tankHeightCm * 100));
}

// Rumus yang sama dengan server. Kalau berbeda, setiap setoran memicu POINT_MISMATCH.
inline int pointsFor(double weightG, double pointsPerKg) { return (int)lround(pointsPerKg * weightG / 1000); }

// Volume tabung timbang dari selisih jarak sensor sebelum dan sesudah dituang.
inline double chamberMl(double emptyCm, double filledCm, double areaCm2) { return oneDecimal((emptyCm - filledCm) * areaCm2); }

// Dibatasi 99 sesuai kontrak, supaya sensor yang salah baca tetap tercatat sebagai penolakan di server.
inline double densityOf(double weightG, double volumeMl) { return std::min(99.0, threeDecimals(weightG / volumeMl)); }

// Air dicek lebih dulu: densitas sendirian baru melewati 0,94 kalau airnya sekitar sepertiga bagian.
inline Decision decide(double volumeMl, double density, bool water, int quality, const Config& c) {
  if (water) return {false, "WATER"};
  if (volumeMl > c.maxDepositMl) return {false, "OVERSIZE"};
  if (density < c.densityMin || density > c.densityMax) return {false, "DENSITY"};
  return {quality >= QUALITY_MIN, nullptr};
}

inline const char* qualityGrade(int quality) {
  if (quality < QUALITY_MIN) return "REJECT";
  if (quality <= 80) return "SEDANG";
  return quality <= 90 ? "BAIK" : "SANGAT BAIK";
}

inline std::string isoTime(time_t utc) {
  time_t wib = utc + 7 * 3600;
  char s[32];
  strftime(s, sizeof s, "%Y-%m-%dT%H:%M:%S+07:00", gmtime(&wib));
  return s;
}

inline std::string depositEvent(uint32_t seq, const std::string& ts, const std::string& uid, double weightG,
                                double volumeMl, double density, bool water, Decision d, double beforeCm,
                                double afterCm, int points) {
  JsonDocument e;
  e["seq"] = seq;
  e["type"] = "deposit";
  e["ts"] = ts;
  e["card_uid"] = uid;
  e["weight_g"] = weightG;
  e["volume_ml"] = volumeMl;
  e["density"] = density;
  e["water_detected"] = water;
  e["accepted"] = d.accepted;
  e["reject_reason"] = d.reason;
  if (!std::isnan(beforeCm)) e["level_before_cm"] = beforeCm;
  if (!std::isnan(afterCm)) e["level_after_cm"] = afterCm;
  e["device_points"] = points;
  std::string s;
  serializeJson(e, s);
  return s;
}

inline std::string drainEvent(uint32_t seq, const std::string& ts, const std::string& uid, double beforeCm,
                              double afterCm) {
  JsonDocument e;
  e["seq"] = seq;
  e["type"] = "drain";
  e["ts"] = ts;
  e["card_uid"] = uid;
  e["level_before_cm"] = beforeCm;
  e["level_after_cm"] = afterCm;
  e["button_pressed"] = true;
  std::string s;
  serializeJson(e, s);
  return s;
}

inline std::string telemetryEvent(uint32_t seq, const std::string& ts, double levelCm, int rssi, uint32_t uptimeS) {
  JsonDocument e;
  e["seq"] = seq;
  e["type"] = "telemetry";
  e["ts"] = ts;
  e["level_cm"] = levelCm;
  e["rssi"] = rssi;
  e["uptime_s"] = uptimeS;
  std::string s;
  serializeJson(e, s);
  return s;
}

// 0 = baris rusak, misalnya listrik mati di tengah penulisan.
inline uint32_t seqOf(const std::string& line) {
  JsonDocument e;
  if (deserializeJson(e, line)) return 0;
  return e["seq"] | 0u;
}

inline std::string syncBody(const char* fw, size_t queueLen, const std::vector<std::string>& lines) {
  std::string b = std::string("{\"fw\":\"") + fw + "\",\"queue_len\":" + std::to_string(queueLen) + ",\"events\":[";
  for (size_t i = 0; i < lines.size(); i++) b += (i ? "," : "") + lines[i];
  return b + "]}";
}

struct SyncReply {
  size_t ack = 0, duplicate = 0, rejected = 0;
  std::vector<uint32_t> done;  // boleh dihapus dari antrean: ack + duplicate + rejected
  int configVersion = 0;
};

// false = balasan tidak dikenal, antrean jangan disentuh.
inline bool parseSyncReply(const std::string& json, SyncReply& out) {
  JsonDocument d;
  if (deserializeJson(d, json) || !d["ack"].is<JsonArray>()) return false;
  for (JsonVariant v : d["ack"].as<JsonArray>()) out.done.push_back(v | 0u), out.ack++;
  for (JsonVariant v : d["duplicate"].as<JsonArray>()) out.done.push_back(v | 0u), out.duplicate++;
  for (JsonVariant v : d["rejected"].as<JsonArray>()) out.done.push_back(v["seq"] | 0u), out.rejected++;
  out.configVersion = d["config_version"] | 0;
  return true;
}

// false = config tidak dikenal, config lama tetap dipakai.
inline bool parseConfig(const std::string& json, Config& out) {
  JsonDocument d;
  if (deserializeJson(d, json) || !d["cards"].is<JsonArray>()) return false;
  Config c;
  c.version = d["config_version"] | 0;
  c.pointsPerKg = d["points_per_kg"] | c.pointsPerKg;
  c.maxDepositMl = d["thresholds"]["max_deposit_ml"] | c.maxDepositMl;
  // ArduinoJson membaca 0.94 sebagai float 0.93999..., jadi dibulatkan agar densitas tepat di ambang tidak ditolak.
  c.densityMin = threeDecimals(d["thresholds"]["density_min"] | c.densityMin);
  c.densityMax = threeDecimals(d["thresholds"]["density_max"] | c.densityMax);
  for (JsonObject k : d["cards"].as<JsonArray>())
    c.cards.push_back({k["uid_hash"] | "", k["role"] == "collector"});
  out = c;
  return true;
}
