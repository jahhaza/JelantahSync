// Uji logika firmware di laptop. Cara menjalankan: firmware/README.md.
// Juga mencetak isi kiriman contoh yang dipakai web/tests/Feature/Api/FirmwarePayloadTest.php.
#undef NDEBUG
#include <assert.h>
#include <stdio.h>

#include "sketch/logic.h"

int main() {
  assert(pointsFor(1820, 10) == 18);  // 2 L; sketch lama memberi 20
  assert(pointsFor(1450, 10) == 15);  // tepat setengah dibulatkan ke atas, sama dengan PHP
  assert(fillPct(30, 30) == 0 && fillPct(3, 30) == 90 && fillPct(172, 30) == 0 && fillPct(-3, 30) == 100);

  Config k;  // ambang bawaan 0,89-0,94 dan 5000 ml
  auto reason = [&](double ml, double g, bool water, int quality) {
    Decision d = decide(ml, densityOf(g, ml), water, quality, k);
    return std::string(d.accepted ? "OK" : d.reason ? d.reason : "MUTU");
  };
  assert(chamberMl(50, 30, 100) == 2000 && std::isnan(chamberMl(50, NAN, 100)));
  assert(reason(2000, 1820, false, 71) == "OK" && reason(2000, 1820, false, 70) == "MUTU");
  assert(reason(2000, 1780, false, 95) == "OK" && reason(2000, 1880, false, 95) == "OK");  // tepat di kedua ambang
  assert(reason(2000, 1778, false, 95) == "DENSITY" && reason(2000, 1882, false, 95) == "DENSITY");
  assert(densityOf(1800, 10) == 99 && reason(10, 1800, false, 95) == "DENSITY");
  assert(reason(5001, 4551, false, 95) == "OVERSIZE");
  // Campuran minyak 0,91 dan air 1,00. Air 20% lolos dari densitas, jadi sensor air tetap wajib.
  assert(reason(2000, 1856, false, 95) == "OK" && reason(2000, 1856, true, 95) == "WATER");
  assert(reason(2000, 1910, false, 95) == "DENSITY" && reason(2000, 1910, true, 95) == "WATER");  // air 50%

  assert(isoTime(1798217065) == "2026-12-25T23:44:25+07:00");

  std::string t = telemetryEvent(7, isoTime(1798217065), 42.5, -60, 12);
  assert(seqOf(t) == 7);
  assert(seqOf(t.substr(0, 30)) == 0 && seqOf("") == 0);

  SyncReply r;
  assert(parseSyncReply(R"({"ack":[1,2],"duplicate":[3],"rejected":[{"seq":4,"code":"INVALID_EVENT"}],"config_version":5})", r));
  assert((r.done == std::vector<uint32_t>{1, 2, 3, 4}) && r.ack == 2 && r.duplicate == 1 && r.rejected == 1 && r.configVersion == 5);
  SyncReply bad;
  assert(!parseSyncReply("<html>502</html>", bad) && !parseSyncReply(R"({"code":"RATE_LIMITED"})", bad) && bad.done.empty());

  Config c;
  assert(parseConfig(R"({"config_version":3,"cards":[{"uid_hash":"sha256:aa","role":"vendor"},{"uid_hash":"sha256:bb","role":"collector"}],"thresholds":{"density_min":0.9,"density_max":0.93,"max_deposit_ml":4000},"points_per_kg":12})", c));
  assert(c.version == 3 && c.cards.size() == 2 && !c.cards[0].collector && c.cards[1].collector && c.pointsPerKg == 12 && c.maxDepositMl == 4000 && c.densityMin == 0.9 && c.densityMax == 0.93);
  assert(!parseConfig("rusak", c) && c.cards.size() == 2);

  // Alur lengkap: setoran diterima, ditolak karena mutu, ditolak karena air, lalu pengangkutan.
  const time_t t0 = 1797765665;
  std::vector<std::string> q;
  auto deposit = [&](uint32_t seq, time_t at, double g, double ml, bool water, int quality, double before, double after) {
    double rho = densityOf(g, ml);
    Decision d = decide(ml, rho, water, quality, k);
    q.push_back(depositEvent(seq, isoTime(at), "04A10001", g, ml, rho, water, d, before, after, d.accepted ? pointsFor(g, 10) : 0));
  };
  deposit(101, t0, 1820.4, 2000, false, 86, 21, 20);
  q.push_back(telemetryEvent(102, isoTime(t0 + 1), 20, -60, 90));
  deposit(103, t0 + 60, 900, 990, false, 55, 20, NAN);
  q.push_back(drainEvent(104, isoTime(t0 + 120), "04FF0011", 20, 29));
  q.push_back(telemetryEvent(105, isoTime(t0 + 121), 29, -60, 210));
  deposit(106, t0 + 180, 1910, 2000, true, 86, 29, 29);
  puts(syncBody("1.1.0", q.size(), q).c_str());
}
