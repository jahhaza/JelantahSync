// Uji logika firmware di laptop. Cara menjalankan: firmware/README.md.
// Juga mencetak isi kiriman contoh yang dipakai web/tests/Feature/Api/FirmwarePayloadTest.php.
#undef NDEBUG
#include <assert.h>
#include <stdio.h>

#include "sketch/logic.h"

int main() {
  assert(pointsFor(1820, 10) == 18);  // 2 L; sketch lama memberi 20
  assert(pointsFor(1450, 10) == 15);  // tepat setengah dibulatkan ke atas, sama dengan PHP
  assert(fillPct(60, 60) == 0 && fillPct(6, 60) == 90 && fillPct(172, 60) == 0 && fillPct(-3, 60) == 100);

  assert(decide(2000, 71, 5000).accepted);
  assert(!decide(2000, 70, 5000).accepted && decide(2000, 70, 5000).reason == nullptr);
  assert(!decide(5001, 95, 5000).accepted && std::string(decide(5001, 95, 5000).reason) == "OVERSIZE");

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
  assert(parseConfig(R"({"config_version":3,"cards":[{"uid_hash":"sha256:aa","role":"vendor"},{"uid_hash":"sha256:bb","role":"collector"}],"thresholds":{"max_deposit_ml":4000},"points_per_kg":12})", c));
  assert(c.version == 3 && c.cards.size() == 2 && !c.cards[0].collector && c.cards[1].collector && c.pointsPerKg == 12 && c.maxDepositMl == 4000);
  assert(!parseConfig("rusak", c) && c.cards.size() == 2);

  // Alur lengkap: setoran diterima, ditolak karena mutu, lalu pengangkutan.
  const time_t t0 = 1797765665;
  std::vector<std::string> q;
  double w = 1820.4, v = oneDecimal(w / OIL_DENSITY);
  q.push_back(depositEvent(101, isoTime(t0), "04A10001", w, v, decide(v, 86, 5000), 42, 39, pointsFor(w, 10)));
  q.push_back(telemetryEvent(102, isoTime(t0 + 1), 39, -60, 90));
  q.push_back(depositEvent(103, isoTime(t0 + 60), "04A10001", 900, oneDecimal(900 / OIL_DENSITY), decide(989, 55, 5000), 39, NAN, 0));
  q.push_back(drainEvent(104, isoTime(t0 + 120), "04FF0011", 39, 58));
  q.push_back(telemetryEvent(105, isoTime(t0 + 121), 58, -60, 210));
  puts(syncBody("1.0.0", q.size(), q).c_str());
}
