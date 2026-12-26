// Firmware mesin JelantahSync (ESP32). Rangkaian: ../diagram.json. Kontrak: docs/device-api-v1.yaml.
// Setiap kejadian disimpan ke flash dulu, baru dikirim. Baris dihapus setelah server menjawab.

#include <HTTPClient.h>
#include <HX711.h>
#include <LiquidCrystal_I2C.h>
#include <LittleFS.h>
#include <MFRC522.h>
#include <Preferences.h>
#include <SPI.h>
#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <Wire.h>
#include <mbedtls/md.h>

#include <ESP32Servo.h>

#include "logic.h"
#include "rahasia.h"

// ==========================================
// 1. PIN DAN KONFIGURASI
// ==========================================

#define RFID_SS 32
#define RFID_RST 4
#define RFID_SCK 18
#define RFID_MOSI 23
#define RFID_MISO 19
#define HX711_DT 16
#define HX711_SCK 17
#define LCD_SDA 21
#define LCD_SCL 22
#define QUALITY_PIN 34
#define TANK_TRIG 26
#define TANK_ECHO 27
#define CHAMBER_TRIG 15
#define CHAMBER_ECHO 36
#define WATER_PIN 39
#define SERVO_DIVERTER 25
#define SERVO_DOOR 14
#define VALVE_RELAY 2  // LOW saat boot, jadi katup tertutup ketika listrik mati atau mesin menyala ulang
#define LED_GREEN 13
#define LED_RED 33
#define BUTTON_PIN 35  // tidak punya pulldown dalam, pakai resistor 10K ke GND

const char* FIRMWARE = "1.1.0";
const float COUNTS_PER_GRAM = 0.42;  // HX711 Wokwi: 21000 hitungan = 50 kg. Alat fisik WAJIB dikalibrasi ulang.
const double TANK_HEIGHT_CM = 30;    // harus sama dengan "tinggi tangki" mesin ini di server
const double CHAMBER_AREA_CM2 = 100;  // luas alas tabung timbang, asumsi. Ukur di alat fisik.
const double MIN_WEIGHT_G = 50;

const int ACCEPT_POSITION = 30;
const int REJECT_POSITION = 150;
const int NEUTRAL_POSITION = 90;
const int DOOR_OPEN = 90;
const int DOOR_CLOSED = 0;

const uint32_t DEBOUNCE_MS = 50;
const uint32_t VALVE_OPEN_MS = 5000;  // shortcut: lama buka tetap, ganti dengan "berat kembali nol" di alat fisik
const uint32_t DEPOSIT_TIMEOUT_MS = 5 * 60000UL;
const uint32_t TELEMETRY_MS = 5 * 60000UL;
const uint32_t BACKOFF_MIN[] = {1, 2, 4, 8, 15};  // menit, sama dengan simulator
const size_t BATCH = 20;                          // batas kontrak 50, dikecilkan demi memori

const char* QUEUE_FILE = "/antrean.jsonl";
const char* QUEUE_TMP = "/antrean.tmp";
const char* CONFIG_FILE = "/config.json";

// GTS Root R4, berlaku sampai 22 Juni 2036.
// shortcut: hanya CA server demo sekarang, tambah CA lain bila sertifikat server pindah penerbit.
const char* ROOT_CA = R"(-----BEGIN CERTIFICATE-----
MIICCTCCAY6gAwIBAgINAgPlwGjvYxqccpBQUjAKBggqhkjOPQQDAzBHMQswCQYD
VQQGEwJVUzEiMCAGA1UEChMZR29vZ2xlIFRydXN0IFNlcnZpY2VzIExMQzEUMBIG
A1UEAxMLR1RTIFJvb3QgUjQwHhcNMTYwNjIyMDAwMDAwWhcNMzYwNjIyMDAwMDAw
WjBHMQswCQYDVQQGEwJVUzEiMCAGA1UEChMZR29vZ2xlIFRydXN0IFNlcnZpY2Vz
IExMQzEUMBIGA1UEAxMLR1RTIFJvb3QgUjQwdjAQBgcqhkjOPQIBBgUrgQQAIgNi
AATzdHOnaItgrkO4NcWBMHtLSZ37wWHO5t5GvWvVYRg1rkDdc/eJkTBa6zzuhXyi
QHY7qca4R9gq55KRanPpsXI5nymfopjTX15YhmUPoYRlBtHci8nHc8iMai/lxKvR
HYqjQjBAMA4GA1UdDwEB/wQEAwIBhjAPBgNVHRMBAf8EBTADAQH/MB0GA1UdDgQW
BBSATNbrdP9JNqPV2Py1PsVq8JQdjDAKBggqhkjOPQQDAwNpADBmAjEA6ED/g94D
9J+uHXqnLrmvT/aDHQ4thQEd0dlq7A/Cr8deVl5c1RxYIigL9zC2L7F8AjEA8GE8
p/SgguMh1YQdc4acLa/KNJvxn7kjNuK8YAOdgLOaVsjh4rsUecrNIdSUtUlD
-----END CERTIFICATE-----
)";

MFRC522 rfid(RFID_SS, RFID_RST);
HX711 scale;
LiquidCrystal_I2C lcd(0x27, 16, 2);
Servo diverterServo;
Servo doorServo;
Preferences nvs;

enum SystemMode { IDLE, DEPOSIT_MODE, COLLECTOR_MODE };
SystemMode currentMode = IDLE;

Config config;
bool configStale = true;
bool storageOk = false;
size_t queueLen = 0;
uint8_t syncFailures = 0;
uint32_t nextSyncAt = 0;
uint32_t lastTelemetryAt = 0;
bool online = false;

std::string currentUid;
double levelBefore = NAN;
double chamberEmpty = NAN;
uint32_t depositStartedAt = 0;

// ==========================================
// 2. LAYAR DAN LAMPU
// ==========================================

void displayLCD(String line1, String line2) {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print(line1.substring(0, 16));
  lcd.setCursor(0, 1);
  lcd.print(line2.substring(0, 16));
  Serial.println("[LCD] " + line1 + " | " + line2);
}

void setLED(bool green, bool red) {
  digitalWrite(LED_GREEN, green);
  digitalWrite(LED_RED, red);
}

bool clockValid() { return time(nullptr) > 1700000000; }

void showReady() {
  currentMode = IDLE;
  setLED(false, false);
  displayLCD("JELANTAHSYNC", !storageOk             ? "STORAGE ERROR"
                             : !clockValid()        ? "Waiting clock"
                             : config.cards.empty() ? "Waiting server"
                             : online               ? "Ready for RFID"
                                                    : "Ready (offline)");
}

void showError(String line1, String line2) {
  setLED(false, true);
  displayLCD(line1, line2);
  delay(2000);
  showReady();
}

// ==========================================
// 3. SENSOR
// ==========================================

bool readButton() {
  static bool lastRaw = false, stable = false;
  static uint32_t changedAt = 0;
  bool raw = digitalRead(BUTTON_PIN);
  if (raw != lastRaw) {
    lastRaw = raw;
    changedAt = millis();
  }
  if (raw == stable || millis() - changedAt < DEBOUNCE_MS) return false;
  stable = raw;
  return stable;
}

std::string readRFID() {
  if (!rfid.PICC_IsNewCardPresent() || !rfid.PICC_ReadCardSerial()) return "";
  std::string uid;
  char hex[3];
  for (byte i = 0; i < rfid.uid.size; i++) {
    snprintf(hex, sizeof hex, "%02X", rfid.uid.uidByte[i]);
    uid += hex;
  }
  rfid.PICC_HaltA();
  rfid.PCD_StopCrypto1();
  return uid;
}

int readQuality() { return constrain(map(analogRead(QUALITY_PIN), 0, 4095, 0, 100), 0, 100); }

// Jarak sensor ke permukaan minyak, NAN bila sensor tidak menjawab.
double readDistance(int trig, int echo) {
  digitalWrite(trig, LOW);
  delayMicroseconds(2);
  digitalWrite(trig, HIGH);
  delayMicroseconds(10);
  digitalWrite(trig, LOW);
  long duration = pulseIn(echo, HIGH, 30000);
  return duration == 0 ? NAN : oneDecimal(duration * 0.0343 / 2);
}

double readTankDistance() { return readDistance(TANK_TRIG, TANK_ECHO); }
double readChamberDistance() { return readDistance(CHAMBER_TRIG, CHAMBER_ECHO); }

// ==========================================
// 4. ANTREAN DI FLASH
// ==========================================

// Nomor disimpan sebelum dipakai: kalau listrik mati, paling buruk ada nomor kosong, bukan nomor kembar.
uint32_t nextSeq() {
  uint32_t seq = nvs.getUInt("seq", 0);
  // Flash kosong berarti nomor lama hilang (Wokwi selalu begitu). Mulai dari jam supaya
  // tidak mengulang nomor yang sudah dikenal server, karena nomor ulang dianggap duplikat.
  seq = seq ? seq + 1 : (uint32_t)time(nullptr);
  return nvs.putUInt("seq", seq) ? seq : 0;
}

bool enqueue(const std::string& line) {
  File f = LittleFS.open(QUEUE_FILE, FILE_APPEND);
  if (!f) return false;
  // Baris baru di depan memisahkan diri dari baris yang terpotong saat listrik mati.
  size_t n = f.printf("\n%s\n", line.c_str());
  f.close();
  if (n != line.size() + 2) return false;
  queueLen++;
  Serial.printf("[ANTREAN] +1, isi %u: %s\n", queueLen, line.c_str());
  return true;
}

void readQueue(std::vector<std::string>& batch) {
  queueLen = 0;
  File f = LittleFS.open(QUEUE_FILE, FILE_READ);
  while (f && f.available()) {
    std::string line = f.readStringUntil('\n').c_str();
    if (!seqOf(line)) continue;
    if (queueLen++ < BATCH) batch.push_back(line);
  }
}

void removeFromQueue(const std::vector<uint32_t>& done) {
  File in = LittleFS.open(QUEUE_FILE, FILE_READ);
  File out = LittleFS.open(QUEUE_TMP, FILE_WRITE);
  bool ok = in && out;
  size_t left = 0;
  while (ok && in.available()) {
    std::string line = in.readStringUntil('\n').c_str();
    uint32_t seq = seqOf(line);
    if (!seq || std::find(done.begin(), done.end(), seq) != done.end()) continue;
    ok = out.printf("%s\n", line.c_str()) == line.size() + 1;
    left++;
  }
  in.close();
  out.close();
  // Kalau gagal, antrean lama tetap utuh. Kiriman ulang aman karena server mengenali nomor yang sama.
  if (ok && LittleFS.rename(QUEUE_TMP, QUEUE_FILE)) queueLen = left;
  else Serial.println("[ANTREAN] gagal dirapikan, akan dikirim ulang");
}

bool recordTelemetry() {
  lastTelemetryAt = millis();
  double level = readTankDistance();
  if (isnan(level)) {
    Serial.println("[SENSOR] ultrasonik tidak menjawab, telemetri dilewati");
    return false;
  }
  uint32_t seq = nextSeq();
  return seq && enqueue(telemetryEvent(seq, isoTime(time(nullptr)), level, WiFi.RSSI(), millis() / 1000));
}

// ==========================================
// 5. SERVER
// ==========================================

std::string sha256(const std::string& in) {
  uint8_t out[32];
  mbedtls_md(mbedtls_md_info_from_type(MBEDTLS_MD_SHA256), (const uint8_t*)in.data(), in.size(), out);
  return std::string((char*)out, sizeof out);
}

std::string toHex(const std::string& bytes) {
  std::string hex;
  char h[3];
  for (uint8_t b : bytes) {
    snprintf(h, sizeof h, "%02x", b);
    hex += h;
  }
  return hex;
}

// HMAC (RFC 2104) disusun sendiri karena mbedtls_md_hmac tidak ada lagi di mbedTLS versi Wokwi.
std::string hmacHex(std::string key, const std::string& body) {
  if (key.size() > 64) key = sha256(key);
  key.resize(64, '\0');
  std::string inner = key, outer = key;
  for (int i = 0; i < 64; i++) inner[i] ^= 0x36, outer[i] ^= 0x5c;
  return toHex(sha256(outer + sha256(inner + body)));
}

std::string uidHash(const std::string& uid) { return "sha256:" + toHex(sha256(uid)); }

// Nilai dari docs/test-vectors/hmac.json, bukan kunci asli.
bool cryptoSelfTest() {
  return hmacHex("test-secret-JS-SWK-001", "") == "2c72b4c783f646f90e4b0715074b71a89d3702b83a030973439dc3fdf4349de1" &&
         uidHash("04A1B2C3") == "sha256:84610f4c410a5cbfbb8b9ceb949a42a5b9f7aa7c258e6c68d479f19660a2b014";
}

int request(const char* method, const char* path, const std::string& body, std::string& reply) {
  static WiFiClientSecure secure;
  static WiFiClient plain;
  String url = String(SERVER_URL) + "/api/v1/devices/" + DEVICE_ID + path;
  bool https = url.startsWith("https://");
  if (https) secure.setCACert(ROOT_CA);

  HTTPClient http;
  http.setConnectTimeout(10000);
  http.setTimeout(15000);
  if (!http.begin(https ? (WiFiClient&)secure : plain, url)) return -1;
  http.addHeader("Content-Type", "application/json");
  http.addHeader("X-Device-Id", DEVICE_ID);
  http.addHeader("X-Protocol", "esp-node-v1");
  http.addHeader("X-Signature", hmacHex(DEVICE_SECRET, body).c_str());
  int code = http.sendRequest(method, (uint8_t*)body.data(), body.size());
  if (code > 0) {
    reply = http.getString().c_str();
  } else if (https) {
    char why[100] = "";
    secure.lastError(why, sizeof why);
    reply = std::string("TLS: ") + why;
  }
  http.end();
  if (code != 200) Serial.printf("[SERVER] %s %s -> %d %s\n", method, path, code, reply.substr(0, 120).c_str());
  return code;
}

bool fetchConfig() {
  std::string reply;
  if (request("GET", "/config", "", reply) != 200 || !parseConfig(reply, config)) return false;
  configStale = false;
  File f = LittleFS.open(CONFIG_FILE, FILE_WRITE);
  if (f) f.print(reply.c_str());
  Serial.printf("[CONFIG] versi %d, %u kartu\n", config.version, config.cards.size());
  return true;
}

bool sendQueue() {
  std::vector<std::string> batch;
  readQueue(batch);
  if (batch.empty()) return true;
  std::string reply;
  SyncReply r;
  if (request("POST", "/sync", syncBody(FIRMWARE, queueLen, batch), reply) != 200 || !parseSyncReply(reply, r)) return false;
  removeFromQueue(r.done);
  if (r.configVersion != config.version) configStale = true;
  Serial.printf("[SYNC] 200 dikirim=%u ack=%u duplikat=%u ditolak=%u sisa=%u\n", batch.size(), r.ack, r.duplicate,
                r.rejected, queueLen);
  return !r.done.empty();
}

void watchConnection() {
#ifdef OFFLINE_SWITCH_PIN  // hanya di rahasia.h untuk uji Wokwi: saklar yang memutus WiFi
  static bool cut = false;
  if (cut != (digitalRead(OFFLINE_SWITCH_PIN) == LOW)) {
    cut = !cut;
    if (cut) WiFi.disconnect();
    else WiFi.begin(WIFI_SSID, WIFI_PASS);
  }
#endif
  if (online == (WiFi.status() == WL_CONNECTED)) return;
  online = !online;
  Serial.printf("[WIFI] %s, antrean %u\n", online ? "tersambung" : "terputus", queueLen);
  showReady();
}

void syncIfDue() {
  if (!clockValid() || !online) return;
  if ((!configStale && !queueLen) || (int32_t)(millis() - nextSyncAt) < 0) return;
  bool wasWaiting = config.cards.empty();
  bool ok = (!configStale || fetchConfig()) && (!queueLen || sendQueue());
  if (ok) {
    syncFailures = 0;
  } else {
    uint32_t minutes = BACKOFF_MIN[min<int>(syncFailures, 4)];
    syncFailures = min<int>(syncFailures + 1, 5);
    nextSyncAt = millis() + minutes * 60000UL;
    Serial.printf("[SYNC] gagal, antrean %u tetap disimpan, coba lagi %u menit\n", queueLen, minutes);
  }
  if (wasWaiting && !config.cards.empty()) showReady();
}

// ==========================================
// 6. SETORAN
// ==========================================

void startDeposit() {
  if (isnan(levelBefore)) return showError("TANK SENSOR", "READ ERROR");
  // Dicek sebelum dituang: sesudahnya minyak sudah di tabung dan tidak punya tempat.
  if (fillPct(levelBefore, TANK_HEIGHT_CM) >= TANK_FULL_PCT) return showError("TANK NEAR FULL", "Deposit blocked");
  if (!scale.wait_ready_timeout(1000)) return showError("HX711 ERROR", "Deposit stopped");
  chamberEmpty = readChamberDistance();
  if (isnan(chamberEmpty)) return showError("CHAMBER SENSOR", "READ ERROR");
  scale.tare();
  currentMode = DEPOSIT_MODE;
  depositStartedAt = millis();
  displayLCD("VENDOR VERIFIED", "Pour used oil");
}

const char* rejectText(const Decision& d) {
  if (!d.reason) return "Quality < 71";
  if (!strcmp(d.reason, "WATER")) return "Water detected";
  return strcmp(d.reason, "DENSITY") ? "Volume too large" : "Wrong density";
}

void finishDeposit() {
  if (!scale.wait_ready_timeout(1000)) return showError("HX711 ERROR", "Deposit stopped");
  double weight = oneDecimal(scale.get_units(10));
  if (weight < MIN_WEIGHT_G) return showError("NO OIL", "Deposit ended");

  double filled = readChamberDistance();
  double volume = chamberMl(chamberEmpty, filled, CHAMBER_AREA_CM2);
  // NAN ikut tertangkap. Tanpa volume, densitas tidak bisa dihitung dan setoran tidak boleh dinilai.
  if (!(volume > 0)) return showError("CHAMBER SENSOR", "READ ERROR");
  double density = densityOf(weight, volume);
  int waterRaw = analogRead(WATER_PIN);
  bool water = waterRaw >= WATER_RAW_MIN;
  int quality = readQuality();
  Decision d = decide(volume, density, water, quality, config);
  int points = d.accepted ? pointsFor(weight, config.pointsPerKg) : 0;
  Serial.printf("[SETORAN] %.1f g, %.1f ml, densitas %.3f, air %s (%d), mutu %d (%s) -> %s, poin %d\n", weight, volume,
                density, water ? "ADA" : "tidak", waterRaw, quality, qualityGrade(quality),
                d.accepted ? "DITERIMA" : d.reason ? d.reason : "MUTU", points);

  setLED(d.accepted, !d.accepted);
  displayLCD(d.accepted ? "OIL ACCEPTED" : "OIL REJECTED",
             d.accepted ? "Draining..." : rejectText(d));
  diverterServo.write(d.accepted ? ACCEPT_POSITION : REJECT_POSITION);
  delay(600);
  digitalWrite(VALVE_RELAY, HIGH);
  delay(VALVE_OPEN_MS);
  digitalWrite(VALVE_RELAY, LOW);
  delay(600);
  diverterServo.write(NEUTRAL_POSITION);

  uint32_t seq = nextSeq();
  if (!seq || !enqueue(depositEvent(seq, isoTime(time(nullptr)), currentUid, weight, volume, density, water, d,
                                    levelBefore, readTankDistance(), points)))
    return showError("SAVE ERROR", "Call officer");
  recordTelemetry();

  if (d.accepted) displayLCD("DEPOSIT SUCCESS", "Points: " + String(points));
  delay(3000);
  showReady();
}

// ==========================================
// 7. PENGANGKUTAN
// ==========================================

void startCollector() {
  if (isnan(levelBefore)) return showError("TANK SENSOR", "READ ERROR");
  currentMode = COLLECTOR_MODE;
  doorServo.write(DOOR_OPEN);
  displayLCD("COLLECTOR MODE", "Empty tank");
}

void finishCollector() {
  double level = readTankDistance();
  if (isnan(level) || fillPct(level, TANK_HEIGHT_CM) > TANK_EMPTY_PCT) {
    setLED(false, true);
    if (isnan(level)) displayLCD("SENSOR ERROR", "Pickup pending");
    else displayLCD("NOT VERIFIED", "Tank not empty");
    delay(2000);
    setLED(false, false);
    displayLCD("COLLECTOR MODE", "Empty tank");
    return;
  }

  uint32_t seq = nextSeq();
  bool saved = seq && enqueue(drainEvent(seq, isoTime(time(nullptr)), currentUid, levelBefore, level));
  doorServo.write(DOOR_CLOSED);
  if (!saved) return showError("SAVE ERROR", "Pickup not saved");
  recordTelemetry();
  setLED(true, false);
  displayLCD("PICKUP SUCCESS", "Door closed");
  delay(2000);
  showReady();
}

void processRFID(const std::string& uid) {
  Serial.printf("[KARTU] %s\n", uid.c_str());
  if (!storageOk) return showError("STORAGE ERROR", "Call officer");
  if (!clockValid()) return showError("CLOCK NOT SET", "Try again later");
  std::string hash = uidHash(uid);
  auto card = std::find_if(config.cards.begin(), config.cards.end(), [&](const CardEntry& c) { return c.uidHash == hash; });
  if (card == config.cards.end()) return showError("ACCESS DENIED", "Unknown RFID");
  currentUid = uid;
  levelBefore = readTankDistance();
  card->collector ? startCollector() : startDeposit();
}

// ==========================================
// 8. SETUP DAN LOOP
// ==========================================

void setup() {
  Serial.begin(115200);
  pinMode(VALVE_RELAY, OUTPUT);
  digitalWrite(VALVE_RELAY, LOW);
  pinMode(QUALITY_PIN, INPUT);
  pinMode(TANK_TRIG, OUTPUT);
  pinMode(TANK_ECHO, INPUT);
  pinMode(CHAMBER_TRIG, OUTPUT);
  pinMode(CHAMBER_ECHO, INPUT);
  pinMode(WATER_PIN, INPUT);
#ifdef OFFLINE_SWITCH_PIN
  pinMode(OFFLINE_SWITCH_PIN, INPUT_PULLUP);
#endif
  pinMode(LED_GREEN, OUTPUT);
  pinMode(LED_RED, OUTPUT);
  pinMode(BUTTON_PIN, INPUT);

  Wire.begin(LCD_SDA, LCD_SCL);
  lcd.init();
  lcd.backlight();
  displayLCD("JELANTAHSYNC", "Initializing...");

  SPI.begin(RFID_SCK, RFID_MISO, RFID_MOSI, RFID_SS);
  rfid.PCD_Init();
  scale.begin(HX711_DT, HX711_SCK);
  scale.set_scale(COUNTS_PER_GRAM);

  diverterServo.setPeriodHertz(50);
  diverterServo.attach(SERVO_DIVERTER, 500, 2400);
  doorServo.setPeriodHertz(50);
  doorServo.attach(SERVO_DOOR, 500, 2400);
  diverterServo.write(NEUTRAL_POSITION);
  doorServo.write(DOOR_CLOSED);

  Serial.printf("[MULAI] %s firmware %s\n", DEVICE_ID, FIRMWARE);
  Serial.printf("[HMAC] uji vektor: %s\n", cryptoSelfTest() ? "OK" : "GAGAL");
  storageOk = nvs.begin("jelantah") && LittleFS.begin(true);
  Serial.printf("[FLASH] %s\n", storageOk ? "OK" : "GAGAL");

  File f = LittleFS.open(CONFIG_FILE, FILE_READ);
  if (f && parseConfig(f.readString().c_str(), config)) Serial.println("[CONFIG] memakai simpanan terakhir");
  std::vector<std::string> unsent;
  readQueue(unsent);
  Serial.printf("[ANTREAN] %u belum terkirim\n", queueLen);

  WiFi.begin(WIFI_SSID, WIFI_PASS);
  configTime(0, 0, "pool.ntp.org", "time.google.com");
  showReady();
}

void loop() {
  static bool hadClock = false;
  if (!hadClock && clockValid()) {
    hadClock = true;
    Serial.printf("[JAM] %s\n", isoTime(time(nullptr)).c_str());
    recordTelemetry();
    showReady();
  }

  bool pressed = readButton();
  if (currentMode == IDLE) {
    watchConnection();
    std::string uid = readRFID();
    if (!uid.empty()) processRFID(uid);
    else if (hadClock && millis() - lastTelemetryAt >= TELEMETRY_MS) recordTelemetry();
    else syncIfDue();
  } else if (currentMode == DEPOSIT_MODE) {
    // Pedagang yang pergi tanpa menekan tombol tidak boleh mengunci mesin.
    if (pressed || millis() - depositStartedAt > DEPOSIT_TIMEOUT_MS) finishDeposit();
  } else if (pressed) {
    finishCollector();
  }
  delay(20);
}
