"""Skematik perkabelan RVM, A3, satuan mm. Jalankan: python docs/perkabelan/buat.py
Menghasilkan skematik.html (dicetak ke PDF), lembar-N.svg, dan tabel pin di README.md."""
from collections import defaultdict
from html import escape
from pathlib import Path

DIR = Path(__file__).parent
TANGGAL, REV = "2026-12-26", "C"
NET = defaultdict(list)  # nama jalur -> tempat dipakai, untuk pemeriksaan sambungan
DAYA = {"GND", "+3V3", "+5V", "+5V_M", "+5V_MDM", "+6V", "+12V", "+12V_A"}
o = []


def g(x1, y1, x2, y2, t=.3):
    o.append(f'<line x1="{x1:g}" y1="{y1:g}" x2="{x2:g}" y2="{y2:g}" stroke-width="{t}"/>')


def path(d, t=.3, isi="none"):
    o.append(f'<path d="{d}" stroke-width="{t}" fill="{isi}"/>')


def kotak(x, y, w, h, t=.45):
    o.append(f'<rect x="{x:g}" y="{y:g}" width="{w:g}" height="{h:g}" stroke-width="{t}" fill="#fff"/>')


def lingkar(x, y, r, isi="#fff", t=.3):
    o.append(f'<circle cx="{x:g}" cy="{y:g}" r="{r}" stroke-width="{t}" fill="{isi}"/>')


def t(x, y, s, n=2.5, a="start", b=False):
    o.append(f'<text x="{x:g}" y="{y:g}" font-size="{n}" text-anchor="{a}"' + (' font-weight="700"' if b else "") + f">{escape(s)}</text>")


def titik(x, y):
    lingkar(x, y, .6, "#000")


def gnd(x, y):
    g(x, y, x, y + 1.5)
    for n, l in enumerate((2, 1.25, .5)):
        g(x - l, y + 1.5 + n * .75, x + l, y + 1.5 + n * .75)


def net(x, y, nama, arah, tempat, p=24):
    """Kabel mendatar dari (x, y) dengan nama jalur. arah -1 ke kiri, 1 ke kanan."""
    NET[nama.rstrip("*")].append(tempat)
    if nama == "GND":
        g(x, y, x + 5 * arah, y)
        return gnd(x + 5 * arah, y)
    g(x, y, x + p * arah, y)
    t(x + p * arah, y - .7, nama, 2.4, "start" if arah < 0 else "end")


def naik(x, y, nama, tempat):
    """Simbol catu daya, garis ke atas dari (x, y)."""
    NET[nama].append(tempat)
    g(x, y, x, y - 3)
    g(x - 2, y - 3, x + 2, y - 3, .45)
    t(x, y - 4, nama, 2.4, "middle")


def modul(x, y, w, ref, nama, kiri=(), kanan=(), jarak=6, p=24):
    """Kotak komponen. Pin: (nomor, nama, jalur); jalur None = tidak disambung, "" = disambung manual."""
    h = jarak * (max(len(kiri), len(kanan)) + 1)
    kotak(x, y, w, h)
    t(x, y - 4.6, ref, 3, b=True)
    t(x, y - 1.3, nama, 2.4)
    for pin, arah, px in ((kiri, -1, x), (kanan, 1, x + w)):
        for n, (no, nm, jalur) in enumerate(pin):
            py = y + jarak * (n + 1)
            ujung = px + 5 * arah
            g(px, py, ujung, py)
            t(px - 1.2 * arah, py + .85, nm, 2.4, "start" if arah < 0 else "end")
            t(px + 2.5 * arah, py - .6, str(no), 1.9, "middle")
            if jalur is None:
                g(ujung - 1, py - 1, ujung + 1, py + 1); g(ujung - 1, py + 1, ujung + 1, py - 1)
            elif jalur:
                net(ujung, py, jalur, arah, ref, p)
    return h


def res(x, y, ref, nilai, tegak=False):
    """Resistor 10 mm dari (x, y) ke kanan atau ke bawah."""
    if tegak:
        g(x, y, x, y + 2); kotak(x - 1.2, y + 2, 2.4, 6, .3); g(x, y + 8, x, y + 10)
        t(x + 2, y + 4.6, ref, 2.3); t(x + 2, y + 7.4, nilai, 2.3)
    else:
        g(x, y, x + 2, y); kotak(x + 2, y - 1.2, 6, 2.4, .3); g(x + 8, y, x + 10, y)
        t(x + 5, y - 2, ref, 2.3, "middle"); t(x + 5, y + 3.7, nilai, 2.3, "middle")


def sekring(x, y, ref, nilai, tegak=True):
    if tegak:
        kotak(x - 1.4, y + 2, 2.8, 8, .3); g(x, y, x, y + 12)
        t(x + 2.6, y + 5.5, ref, 2.5, b=True); t(x + 2.6, y + 8.5, nilai, 2.4)
    else:
        kotak(x + 2, y - 1.4, 8, 2.8, .3); g(x, y, x + 12, y)
        t(x + 6, y - 2.4, f"{ref} {nilai}", 2.4, "middle")


def kap(x, y, ref, nilai, plus=True):
    g(x, y, x, y + 4); g(x - 2.2, y + 4, x + 2.2, y + 4, .5); g(x - 2.2, y + 5.3, x + 2.2, y + 5.3, .5); g(x, y + 5.3, x, y + 9)
    if plus:
        t(x - 3.6, y + 3.6, "+", 2.6, "middle")
    t(x + 3.2, y + 4.4, ref, 2.3); t(x + 3.2, y + 7.2, nilai, 2.3)


def kontak(x, y, nc=False, p=12):
    """Kontak mendatar sepanjang p."""
    a, b = x + 3, x + p - 3
    g(x, y, a, y); g(b, y, x + p, y)
    if nc:
        g(a, y, b + .6, y - 2.2, .4); g(b, y, b, y - 2.6)
    else:
        g(a, y, b - .4, y - 2.8, .4)


def dioda(x, y1, y2, ref, nilai):
    """Dioda tegak, katoda di atas (y1)."""
    m = (y1 + y2) / 2
    g(x, y1, x, y2); path(f"M{x-1.8:g} {m+1.6:g}L{x+1.8:g} {m+1.6:g}L{x:g} {m-1.6:g}Z", .3, "#fff"); g(x - 1.8, m - 1.6, x + 1.8, m - 1.6, .4)
    t(x + 2.8, m - .2, ref, 2.3); t(x + 2.8, m + 2.6, nilai, 2.3)


def catatan(x, y, baris):
    t(x, y, "CATATAN", 2.6, b=True)
    for n, s in enumerate(baris):
        t(x, y + 4.2 * (n + 1), f"{n + 1}. {s}", 2.4)


LEMBAR = []


def lembar(judul, gambar):
    o.clear()
    gambar()
    no = len(LEMBAR) + 1
    # bingkai dan kisi
    o.append('<rect x="10" y="10" width="400" height="277" fill="none" stroke-width=".7"/><rect x="5" y="5" width="410" height="287" fill="none" stroke-width=".25"/>')
    for n in range(8):
        x = 10 + 50 * n
        if n: g(x, 5, x, 10, .25); g(x, 287, x, 292, .25)
        t(x + 25, 8.5, str(n + 1), 2.6, "middle"); t(x + 25, 290.5, str(n + 1), 2.6, "middle")
    for n in range(6):
        y = 10 + 277 / 6 * n
        if n: g(5, y, 10, y, .25); g(410, y, 415, y, .25)
        t(7.5, y + 24, "ABCDEF"[n], 2.6, "middle"); t(412.5, y + 24, "ABCDEF"[n], 2.6, "middle")
    # etiket
    X, Y = 250, 257
    kotak(X, Y, 160, 30, .7)
    for y in (10, 20): g(X, Y + y, X + 160, Y + y)
    g(X + 90, Y, X + 90, Y + 20); g(X + 125, Y, X + 125, Y + 20)
    for x in (45, 90, 125): g(X + x, Y + 20, X + x, Y + 30)
    for x, y, k, v, n in ((0, 0, "PROYEK", "Mesin RVM JelantahSync", 3.6), (90, 0, "NO. GAMBAR", f"JS-RVM-EL-{no:02d}", 3.2), (125, 0, "LEMBAR", f"{no} / @@", 3.2),
                          (0, 10, "JUDUL", judul, 3.6), (90, 10, "TANGGAL", TANGGAL, 3), (125, 10, "REVISI", REV, 3.2),
                          (0, 20, "DIGAMBAR", "Tim JelantahSync", 2.8), (45, 20, "DIPERIKSA", "", 3), (90, 20, "UKURAN", "A3", 3), (125, 20, "STATUS", "RANCANGAN", 3)):
        t(X + x + 1.5, Y + y + 3, k, 1.8); t(X + x + 1.5, Y + y + 8, v, n, b=True)
    LEMBAR.append("".join(o))


# ---------- data yang juga dipakai tabel README ----------
# Tanda * = belum ada di firmware sekarang.
ESP_KIRI = [(1, "3V3", "+3V3"), (2, "EN", None), (3, "IO36", "PROBE_F*"), (4, "IO39", "AIR"), (5, "IO34", "MUTU"), (6, "IO35", "BTN_SELESAI"), (7, "IO32", "RFID_SS"),
            (8, "IO33", "SUHU*"), (9, "IO25", "SERVO_PWM"), (10, "IO26", "MDM_RX*"), (11, "IO27", "TANGKI_RX*"), (12, "IO14", "AIR_EKS*"), (13, "IO12", None),
            (14, "GND", "GND"), (15, "IO13", "TABUNG_ECHO*"), (16, "SD2", None), (17, "SD3", None), (18, "CMD", None), (19, "5V", "+5V")]
ESP_KANAN = [(1, "GND", "GND"), (2, "IO23", "SPI_MOSI"), (3, "IO22", "I2C_SCL"), (4, "TXD0", None), (5, "RXD0", None), (6, "IO21", "I2C_SDA"), (7, "GND", "GND"),
             (8, "IO19", "SPI_MISO"), (9, "IO18", "SPI_SCK"), (10, "IO5", "SD_CS*"), (11, "IO17", "HX_SCK"), (12, "IO16", "HX_DT"), (13, "IO4", "RFID_RST"),
             (14, "IO0", None), (15, "IO2", "K1_IN"), (16, "IO15", "MDM_TX*"), (17, "SD1", None), (18, "SD0", None), (19, "CLK", None)]
MCP_KIRI = [(9, "VDD", "+3V3"), (10, "VSS", "GND"), (12, "SCL", "I2C_SCL"), (13, "SDA", "I2C_SDA"), (15, "A0", "GND"), (16, "A1", "GND"), (17, "A2", "GND"), (18, "RESET", "MCP_RST*"), (20, "INTA", None), (19, "INTB", None)]
MCP_KANAN = [(1, "GPB0", "LVL_UTAMA*"), (2, "GPB1", "LVL_TOLAK*"), (3, "GPB2", "LVL_TABUNG*"), (4, "GPB3", "BOCOR*"), (5, "GPB4", "POS_TERIMA*"), (6, "GPB5", "POS_TOLAK*"), (7, "GPB6", "TUTUP*"), (8, "GPB7", None),
             (21, "GPA0", "BTN_BATAL*"), (22, "GPA1", "LED_HIJAU*"), (23, "GPA2", "LED_KUNING*"), (24, "GPA3", "LED_MERAH*"), (25, "GPA4", "BUZZER*"), (26, "GPA5", "K2_IN*"), (27, "GPA6", "K3_IN*"), (28, "GPA7", "TABUNG_TRIG*")]


def s_daya():
    t(20, 22, "MASUKAN 220 V AC, 50 Hz", 3.2, b=True)
    kotak(25, 34, 16, 34); t(25, 29.4, "X1", 3, b=True); t(25, 32.7, "Tusuk kontak 3 kutub", 2.4)
    for y, s in ((40, "L"), (50, "N"), (62, "PE")): t(33, y + .9, s, 2.6, "middle")
    # ELCB, MCB
    kotak(66, 33, 24, 24); t(66, 28.4, "Q1", 3, b=True); t(66, 31.7, "ELCB 2P, 30 mA", 2.4)
    for y in (40, 50): g(41, y, 72, y); kontak(72, y); g(84, y, 116 if y == 40 else 156, y)
    g(78, 38, 78, 53, .2)
    kotak(110, 33, 24, 13); t(110, 28.4, "Q2", 3, b=True); t(110, 31.7, "MCB 1P, C10", 2.4)
    g(110, 40, 116, 40); kontak(116, 40); g(128, 40, 156, 40)
    g(41, 62, 156, 62); titik(146, 62); g(146, 62, 146, 72)
    for n, l in enumerate((2.6, 1.7, .8)): g(146 - l, 72 + n, 146 + l, 72 + n, .4)
    t(151, 74, "Rangka, pintu, nampan logam", 2.4)
    kotak(161, 34, 34, 34); t(161, 29.4, "G1", 3, b=True); t(161, 32.7, "Mean Well LRS-150-12", 2.4)
    for y, s in ((40, "L"), (50, "N"), (62, "FG")): t(162.2, y + .9, s, 2.4); g(156, y, 161, y)
    for y in (44, 54): g(195, y, 200, y)
    t(193.8, 44.9, "+V", 2.4, "end"); t(193.8, 54.9, "-V", 2.4, "end"); t(178, 65, "12 V, 12,5 A", 2.4, "middle")
    # UPS dan aki
    kotak(240, 34, 40, 34); t(240, 29.4, "U5", 3, b=True); t(240, 32.7, "Modul DC-UPS 12 V, pengisi aki SLA (*)", 2.4)
    g(200, 44, 240, 44); g(200, 54, 240, 54)
    for y, a, b in ((44, "IN+", "BAT+"), (54, "IN-", "BAT-")): t(241.2, y + .9, a, 2.4); t(278.8, y + .9, b, 2.4, "end")
    titik(220, 54); g(220, 54, 220, 58); gnd(220, 58)
    g(280, 44, 300, 44); sekring(300, 44, "F1", "10 A", False); g(312, 44, 335, 44); g(280, 54, 335, 54)
    g(335, 44, 335, 47.6); g(331, 47.6, 339, 47.6, .3); g(333, 49, 337, 49, .8); g(335, 49, 335, 54)
    t(342, 47.5, "GB1", 3, b=True); t(342, 51, "Aki VRLA 12 V, 7 Ah", 2.4); t(329, 47, "+", 2.8, "middle")
    # rel 12 V
    t(260, 66, "OUT+", 2.4, "middle"); g(260, 68, 260, 92)
    g(30, 92, 385, 92, .7); titik(260, 92); t(30, 90, "+12V", 3, b=True); t(385, 90, "Rel +12 V, terminal X2", 2.4, "end")
    NET["+12V"] += ["rel", "U5"]
    for x, f, a, ref, nama, keluar, v in ((60, "F2", "3 A", "U2", "Buck 12 V ke 5 V", "+5V", "Logika"), (140, "F3", "3 A", "U3", "Buck 12 V ke 5 V", "+5V_M", "Modem")):
        titik(x, 92); g(x, 92, x, 126); sekring(x, 126, f, a); g(x, 138, x, 150); buck(x, ref, nama, keluar, v)
    # tombol darurat
    titik(220, 92); g(220, 92, 220, 97); g(220, 97, 224.2, 104.6, .45); g(220, 104, 225, 104); g(220, 104, 220, 114)
    g(222.4, 100.8, 230, 100.8, .2); path("M230 97.8A3 3 0 0 1 230 103.8Z", .4, "#fff")
    t(236, 100, "S0", 3, b=True); t(236, 103.6, "Tombol darurat, kontak NC", 2.4)
    g(220, 114, 320, 114, .5); titik(220, 114); t(320, 112.6, "+12 V setelah tombol darurat", 2.4, "end")
    g(220, 114, 220, 126); sekring(220, 126, "F4", "3 A"); g(220, 138, 220, 150); buck(220, "U4", "Buck 12 V ke 6 V", "+6V", "Servo")
    g(320, 114, 320, 126); sekring(320, 126, "F5", "5 A"); g(320, 138, 320, 186); NET["+12V_A"].append("F5")
    t(323, 184, "+12V_A", 2.8, b=True); t(323, 188, "Aktuator", 2.4); path("M318.4 183L320 186.4L321.6 183", .4)
    catatan(20, 222, ["Bagian 220 V AC hanya dikerjakan dan diperiksa oleh teknisi listrik.", "Setel U2 dan U3 ke 5,0 V dan U4 ke 6,0 V sebelum beban disambung.",
                      "Semua GND DC bertemu di satu titik pada terminal X2.", "S0 memutus servo, katup, kunci, lampu, dan buzzer. Pengendali dan modem tetap menyala.",
                      "Nilai sekring adalah nilai awal. Hitung ulang dari arus terukur.", "Tanda (*): komponen usulan, belum ada di CAD.", "Kabel AC 3 x 1,5 mm2. Rel +12 V 1,5 mm2. Sinyal 0,25 mm2."])


def buck(x, ref, nama, keluar, untuk):
    kotak(x - 14, 150, 28, 18); t(x + 3, 145.4, ref, 3, b=True); t(x + 3, 148.7, nama, 2.4)
    t(x, 153.4, "IN+", 2.3, "middle"); t(x, 166.6, "OUT+", 2.3, "middle"); t(x + 12.8, 160, "GND", 2.3, "end")
    g(x + 14, 159, x + 20, 159); gnd(x + 20, 159)
    g(x, 168, x, 186); path(f"M{x-1.6} 183L{x} 186.4L{x+1.6} 183", .4)
    t(x + 3, 184, keluar, 2.8, b=True); t(x + 3, 188, untuk, 2.4); NET[keluar].append(ref)


def s_esp():
    modul(185, 40, 44, "U1", "ESP32-DevKitC V4 (WROOM-32)", ESP_KIRI, ESP_KANAN, 7, 28)
    modul(50, 40, 34, "U6", "Pembaca RFID PN532, mode SPI", [], [(1, "SCK", "SPI_SCK"), (2, "MISO", "SPI_MISO"), (3, "MOSI", "SPI_MOSI"), (4, "SS", "RFID_SS"), (5, "RSTPDN", "RFID_RST"), (6, "VCC", "+3V3"), (7, "GND", "GND")])
    modul(50, 108, 34, "U7", "Modul microSD 3,3 V", [], [(1, "CS", "SD_CS*"), (2, "SCK", "SPI_SCK"), (3, "MOSI", "SPI_MOSI"), (4, "MISO", "SPI_MISO"), (5, "VCC", "+3V3"), (6, "GND", "GND")])
    modul(50, 170, 34, "U8", "Modem 4G SIM7600", [], [(1, "RXD", "MDM_RX*"), (2, "TXD", "MDM_TX*"), (3, "VIN", "+5V_MDM"), (4, "GND", "GND")])
    naik(35, 180, "+5V_MDM", "C1"); kap(35, 180, "C1", "1000 uF"); gnd(35, 189)
    modul(325, 40, 34, "U9", "Penggeser level I2C 4 kanal (*)", [(1, "LV", "+3V3"), (2, "LV1", "I2C_SDA"), (3, "LV2", "I2C_SCL"), (4, "GND", "GND")], [(5, "HV", "+5V"), (6, "HV1", "SDA_5V*"), (7, "HV2", "SCL_5V*"), (8, "GND", "GND")])
    modul(325, 92, 34, "U10", "LCD 20x4, PCF8574, alamat 0x27", [(1, "GND", "GND"), (2, "VCC", "+5V"), (3, "SDA", "SDA_5V*"), (4, "SCL", "SCL_5V*")])
    modul(325, 144, 34, "U11", "RTC DS3231, alamat 0x68", [(1, "VCC", "+3V3"), (2, "SDA", "I2C_SDA"), (3, "SCL", "I2C_SCL"), (4, "GND", "GND")])
    catatan(20, 226, ["Nomor pin U1 mengikuti header J2 (kiri) dan J3 (kanan).", "IO0, IO12, TXD0, dan RXD0 dikosongkan karena dipakai saat boot dan USB.",
                      "IO34, IO35, IO36, dan IO39 hanya masukan, tanpa pull-up dalam. Tegangan maksimal 3,3 V.", "Periksa level UART modul U8 (1,8 V atau 3,3 V) sebelum disambung.",
                      "Tanda *: jalur atau komponen usulan, belum ada di firmware 1.1.0.", "Tanda silang: pin tidak disambung."])


def pembagi(x, y, masuk, keluar, r1, r2, tempat):
    """masuk -> R 10k -> keluar, R 20k ke GND."""
    net(x, y, masuk, -1, tempat, 16); res(x, y, r1, "10k"); titik(x + 10, y); net(x + 10, y, keluar, 1, tempat, 26)
    res(x + 10, y, r2, "20k", True); gnd(x + 10, y + 10)


def s_sensor():
    # jembatan load cell
    cx, cy = 45, 55
    path(f"M{cx} {cy-14}L{cx+14} {cy}L{cx} {cy+14}L{cx-14} {cy}Z"); t(25, 33.4, "B1", 3, b=True); t(25, 36.7, "Load cell CZL601, 20 kg", 2.4)
    for dx, dy in ((7, -7), (7, 7), (-7, 7), (-7, -7)):
        o.append(f'<rect x="{cx+dx-3}" y="{cy+dy-1.2}" width="6" height="2.4" fill="#fff" stroke-width=".3" transform="rotate({45 if dx*dy>0 else -45} {cx+dx} {cy+dy})"/>')
    modul(100, 38, 34, "U12", "Penguat HX711", [(1, "E+", ""), (2, "A+", ""), (3, "A-", ""), (4, "E-", "")], [(5, "VCC", "+3V3"), (6, "DT", "HX_DT"), (7, "SCK", "HX_SCK"), (8, "GND", "GND")], 8)
    path(f"M{cx} 41L{cx} 38L88 38L88 46L95 46"); path("M59 55L80 55L80 54L95 54"); path(f"M31 55L27 55L27 74L84 74L84 62L95 62"); path("M45 69L45 71.5L90 71.5L90 70L95 70")
    # konduktivitas
    t(215, 33.4, "B2", 3, b=True); t(215, 36.7, "Pin konduktivitas M4, 2 buah", 2.4)
    net(240, 50, "AIR_EKS*", -1, "R1"); res(240, 50, "R1", "10k"); titik(255, 50); g(250, 50, 260, 50); net(260, 50, "AIR", 1, "B2")
    g(255, 50, 255, 57); lingkar(255, 58, 1); lingkar(255, 65, 1); g(255, 66, 255, 69); gnd(255, 69); t(259, 62.5, "Celah pin", 2.4)
    # kapasitif
    modul(60, 102, 34, "U13", "Osilator NE555, probe kapasitif PTFE (B3)", [(1, "P+", ""), (2, "P-", "")], [(3, "VCC", "+5V"), (4, "OUT", "F_5V*"), (5, "GND", "GND")])
    g(55, 108, 40, 108); g(55, 114, 40, 114); g(40, 108, 40, 110.2); g(40, 111.8, 40, 114); g(36.5, 110.2, 43.5, 110.2, .5); g(36.5, 111.8, 43.5, 111.8, .5); t(30, 112, "B3", 2.6, b=True)
    pembagi(150, 114, "F_5V*", "PROBE_F*", "R2", "R3", "R2")
    # kekeruhan
    modul(235, 102, 34, "B4", "Sensor kekeruhan analog (**)", [], [(1, "VCC", "+5V"), (2, "OUT", "MUTU_5V"), (3, "GND", "GND")])
    pembagi(325, 114, "MUTU_5V", "MUTU", "R4", "R5", "R4")
    # tangki, suhu
    modul(60, 158, 34, "B5", "Ultrasonik A02YYUW, versi UART", [], [(1, "VCC", "+3V3"), (2, "GND", "GND"), (3, "RX", None), (4, "TX", "TANGKI_RX*")])
    modul(235, 158, 34, "B6", "Suhu DS18B20", [], [(1, "GND", "GND"), (2, "DQ", ""), (3, "VDD", "+3V3")], 8)
    g(274, 174, 310, 174); titik(310, 174); net(310, 174, "SUHU*", 1, "B6"); res(310, 164, "R6", "4k7", True); naik(310, 164, "+3V3", "R6")
    modul(235, 204, 34, "B8", "Ultrasonik HC-SR04, jarak isi tabung uji (**)", [], [(1, "VCC", "+5V"), (2, "TRIG", "TABUNG_TRIG*"), (3, "ECHO", "ECHO_5V*"), (4, "GND", "GND")], p=26)
    pembagi(330, 222, "ECHO_5V*", "TABUNG_ECHO*", "R12", "R13", "R12")
    catatan(20, 226, ["B1 memakai kabel berpelindung. Pelindung disambung ke GND di sisi U12 saja.", "R1 hanya diberi tegangan saat pengukuran, supaya B2 tidak terkorosi.",
                      "R2/R3, R4/R5, dan R12/R13 menurunkan keluaran 5 V ke maksimal 3,3 V.", "B8 mengukur volume untuk menghitung densitas. Ketelitiannya wajib diuji dengan volume minyak yang diketahui.",
                      "Tanda *: usulan, belum ada di firmware 1.1.0.", "Tanda (**): ada di RAB, usulan tambahan, belum ada di CAD asli."])


def s_io():
    modul(95, 40, 36, "U14", "Penambah pin MCP23017, alamat 0x20 (*)", MCP_KIRI, MCP_KANAN, 8, 28)
    net(45, 150, "MCP_RST*", -1, "R7"); g(45, 150, 48, 150); res(48, 140, "R7", "10k", True); naik(48, 140, "+3V3", "R7")
    # masukan kontak
    t(205, 28, "MASUKAN KONTAK (pull-up dalam U14)", 2.8, b=True)
    for n, (ref, nm, j) in enumerate((("S1", "Pelampung tangki utama", "LVL_UTAMA*"), ("S2", "Pelampung tangki tolak", "LVL_TOLAK*"), ("S3", "Pelampung tabung uji", "LVL_TABUNG*"), ("S4", "Limit switch, posisi terima", "POS_TERIMA*"),
                                      ("S5", "Limit switch, posisi tolak", "POS_TOLAK*"), ("S6", "Reed switch MC38, tutup corong", "TUTUP*"), ("S7", "Tombol BATAL", "BTN_BATAL*"))):
        y = 40 + 11 * n
        net(230, y, j, -1, ref, 26); kontak(230, y); g(242, y, 246, y); g(246, y, 246, y + (11 if n < 6 else 3)); t(250, y - .4, ref, 2.6, b=True); t(257, y - .4, nm, 2.4)
        if n: titik(246, y)
    gnd(246, 109)
    modul(325, 48, 34, "B7", "Sensor bocor FSIR02", [(1, "VCC", "+3V3"), (2, "OUT", "BOCOR*"), (3, "GND", "GND")])
    # tombol selesai
    t(325, 84, "S8", 2.6, b=True); t(332, 84, "Tombol SELESAI", 2.4)
    naik(325, 92, "+3V3", "S8"); g(325, 92, 325, 95); g(325, 95, 328, 95); kontak(328, 95); titik(340, 95); net(340, 95, "BTN_SELESAI", 1, "S8", 28); res(340, 95, "R8", "10k", True); gnd(340, 105)
    # keluaran
    modul(230, 138, 36, "U15", "Penguat ULN2803A (*)", [(1, "IN1", "LED_HIJAU*"), (2, "IN2", "LED_KUNING*"), (3, "IN3", "LED_MERAH*"), (4, "IN4", "BUZZER*"), (9, "GND", "GND")],
          [(18, "OUT1", ""), (17, "OUT2", ""), (16, "OUT3", ""), (15, "OUT4", ""), (10, "COM", "")], 12, 28)
    for n, (ref, nm) in enumerate((("H1", "Lampu hijau"), ("H2", "Lampu kuning"), ("H3", "Lampu merah"), ("P1", "Buzzer"))):
        y = 150 + 12 * n
        g(271, y, 300, y); lingkar(303, y, 3); g(306, y, 338, y); titik(338, y)
        if n < 3: g(300.9, y - 2.1, 305.1, y + 2.1); g(300.9, y + 2.1, 305.1, y - 2.1)
        else: t(303, y + 1, "BZ", 2.2, "middle")
        t(309, y - 4, ref, 2.6, b=True); t(315, y - 4, nm, 2.4)
    g(271, 198, 338, 198); g(338, 146, 338, 198); naik(338, 146, "+12V_A", "U15")
    catatan(20, 226, ["Kontak S1 sampai S7 menutup ke GND.", "Lampu dan buzzer 12 V DC, dikendalikan dari sisi negatif oleh U15.", "GPB7 dan GPA7 hanya untuk keluaran. GPB7 cadangan. INTA tidak dipakai, masukan U14 dibaca berkala.",
                      "Periksa jenis keluaran B7 sebelum disambung ke U14.", "Tanda *: usulan, belum ada di firmware 1.1.0 dan CAD."])


def s_aktuator():
    modul(80, 45, 40, "K1-K4", "Modul relai 4 kanal, 5 V, aktif HIGH", [(1, "IN1", "K1_IN"), (2, "IN2", "K2_IN*"), (3, "IN3", "K3_IN*"), (4, "IN4", None), (5, "VCC", "+5V"), (6, "GND", "GND")], [], 9)
    for n, (r, j) in enumerate((("R9", "K1_IN"), ("R10", "K2_IN*"), ("R11", "K3_IN*"))):
        y = 128 + 20 * n
        net(60, y, j, -1, r); res(60, y, r, "10k"); g(70, y, 74, y); gnd(74, y)
    t(36, 119, "Pull-down masukan relai", 2.6, b=True)
    X = 175
    for y, k, beban, nama, ref in ((50, "K1", "M", "Katup motor CWX25S, 12 V", "Y1"), (92, "K2", "Y", "Kunci solenoid, 12 V", "Y2")):
        naik(X, y, "+12V_A", k); g(X, y, X, y + 4); g(X, y + 4, X + 8, y + 4); kontak(X + 8, y + 4, p=14); t(X + 15, y - 1.5, f"{k} (NO)", 2.6, "middle", True)
        g(X + 22, y + 4, X + 50, y + 4); g(X + 50, y + 4, X + 50, y + 10)
        if beban == "M": lingkar(X + 50, y + 14, 4); t(X + 50, y + 15.1, "M", 3, "middle")
        else:
            kotak(X + 46, y + 10, 8, 8, .35); g(X + 46, y + 18, X + 54, y + 10)
            titik(X + 35, y + 4); g(X + 35, y + 4, X + 35, y + 6); dioda(X + 35, y + 6, y + 20, "", ""); t(X + 20, y + 12, "D1", 2.3); t(X + 20, y + 14.8, "1N4007", 2.3)
            g(X + 35, y + 20, X + 35, y + 22); g(X + 35, y + 22, X + 50, y + 22); titik(X + 50, y + 22)
        g(X + 50, y + 18, X + 50, y + 24); gnd(X + 50, y + 24)
        t(X + 58, y + 12.5, ref, 3, b=True); t(X + 58, y + 16, nama, 2.4)
    net(X + 8, 146, "+5V_M", -1, "K3", 16); kontak(X + 8, 146, True, 14); t(X + 15, 140.5, "K3 (NC)", 2.6, "middle", True); net(X + 22, 146, "+5V_MDM", 1, "K3"); t(X + 58, 147, "Catu modem U8, diputus untuk reset", 2.4)
    modul(310, 45, 34, "M1", "Servo diverter DS3218", [(1, "PWM", "SERVO_PWM"), (2, "V+", "+6V"), (3, "GND", "GND")], [], 8)
    naik(300, 98, "+6V", "C2"); kap(300, 98, "C2", "1000 uF"); gnd(300, 107); t(318, 104, "Pasang di dekat M1", 2.4)
    catatan(20, 226, ["R9 sampai R11 menjaga relai tetap mati selama U1 dan U14 menyala.", "Jangan memakai modul relai aktif LOW, karena katup terbuka saat boot.",
                      "Pilih versi Y1 yang menutup sendiri saat listrik putus, lalu ikuti label kabel di badannya.", "Kanal K4 cadangan.", "Tanda *: usulan, belum ada di firmware 1.1.0."])


BOM = [("U1", "ESP32-DevKitC V4", 1, "CAD"), ("U2, U3, U4", "Modul buck", 3, "CAD"), ("U5", "Modul DC-UPS 12 V", 1, "Usulan"), ("U6", "Pembaca RFID PN532", 1, "CAD"), ("U7", "Modul microSD", 1, "CAD"),
       ("U8", "Modem 4G SIM7600", 1, "CAD"), ("U9", "Penggeser level I2C", 1, "Usulan"), ("U10", "LCD 20x4 I2C", 1, "CAD"), ("U11", "RTC DS3231", 1, "CAD"), ("U12", "Penguat HX711", 1, "CAD"),
       ("U13", "Osilator NE555", 1, "CAD"), ("U14", "MCP23017", 1, "Usulan"), ("U15", "ULN2803A", 1, "Usulan"), ("K1-K4", "Modul relai 4 kanal", 1, "CAD"), ("G1", "Mean Well LRS-150-12", 1, "CAD"),
       ("GB1", "Aki VRLA 12 V 7 Ah", 1, "CAD"), ("Q1", "ELCB 2P 30 mA", 1, "CAD"), ("Q2", "MCB 1P C10", 1, "CAD"), ("B1", "Load cell CZL601 20 kg", 1, "CAD"), ("B2", "Pin konduktivitas M4", 2, "CAD"),
       ("B3", "Probe kapasitif PTFE", 1, "CAD"), ("B4", "Sensor kekeruhan analog", 1, "RAB"), ("B5", "Ultrasonik A02YYUW", 1, "CAD"), ("B6", "Suhu DS18B20", 1, "CAD"), ("B7", "Sensor bocor FSIR02", 1, "CAD"), ("B8", "Ultrasonik HC-SR04", 1, "RAB"),
       ("S0", "Tombol darurat", 1, "CAD"), ("S1, S2, S3", "Float switch SS316", 3, "CAD"), ("S4, S5", "Limit switch KW11", 2, "CAD"), ("S6", "Reed switch MC38", 1, "CAD"), ("S7, S8", "Tombol Batal dan Selesai", 2, "CAD"),
       ("H1, H2, H3", "Lampu pilot 12 V", 3, "CAD"), ("P1", "Buzzer panel 12 V", 1, "CAD"), ("M1", "Servo DS3218", 1, "CAD"), ("Y1", "Katup motor CWX25S", 1, "CAD"), ("Y2", "Kunci solenoid 12 V", 1, "CAD"),
       ("F1", "Sekring 10 A", 1, "Usulan"), ("F2, F3, F4", "Sekring 3 A", 3, "Usulan"), ("F5", "Sekring 5 A", 1, "Usulan"), ("C1, C2", "Kapasitor 1000 uF", 2, "Usulan"), ("D1", "Dioda 1N4007", 1, "Usulan"),
       ("R1, R2, R4, R7-R12", "Resistor 10 kOhm", 9, "Usulan"), ("R3, R5, R13", "Resistor 20 kOhm", 3, "Usulan"), ("R6", "Resistor 4,7 kOhm", 1, "Usulan"), ("X1, X2", "Tusuk kontak, terminal block", 2, "CAD")]


def s_bom():
    for k in range(2):
        x, baris = 20 + 195 * k, BOM[23 * k:23 * (k + 1)]
        h = 8 * (len(baris) + 1)
        kotak(x, 22, 185, h)
        for d in (12, 60, 135, 152): g(x + d, 22, x + d, 22 + h)
        for d, s in ((2, "No."), (14, "Kode"), (62, "Komponen"), (137, "Jumlah"), (154, "Sumber")): t(x + d, 27.6, s, 2.8, b=True)
        for n, (r, nm, q, a) in enumerate(baris):
            y = 22 + 8 * (n + 1)
            g(x, y, x + 185, y)
            for d, s in ((2, 23 * k + n + 1), (14, r), (62, nm), (137, q), (154, a)): t(x + d, y + 5.5, str(s), 2.8)
    catatan(20, 226, ["CAD: ada di rakitan CAD mesin RVM.", "RAB: ada di RAB hardware, usulan tambahan untuk CAD asli.", "Usulan: perlu ditambahkan ke CAD dan RAB.", "Catu 3,3 V sensor diambil dari regulator U1. Ukur arusnya sebelum semua modul disambung."])


def main():
    for judul, f in (("Catu daya", s_daya), ("Pengendali dan komunikasi", s_esp), ("Sensor", s_sensor), ("Masukan dan keluaran panel", s_io), ("Aktuator", s_aktuator), ("Daftar komponen", s_bom)):
        lembar(judul, f)
    # pemeriksaan sambungan: tiap jalur harus punya minimal dua ujung
    sendiri = {n: v for n, v in NET.items() if len(set(v)) < 2}
    assert not sendiri, f"jalur dengan satu ujung: {sendiri}"
    for daftar in (ESP_KIRI + ESP_KANAN, MCP_KIRI + MCP_KANAN):
        j = [n for _, _, n in daftar if n and n not in DAYA]
        assert len(j) == len(set(j)), "satu jalur dipakai dua pin"
    svg = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 420 297" width="420mm" height="297mm" font-family="Arial, sans-serif"><rect width="420" height="297" fill="#fff"/>'
           f'<style>line,path,rect,circle{{stroke:#000;stroke-linejoin:round}}svg>rect:first-child{{stroke:none}}</style>{s.replace("@@", str(len(LEMBAR)))}</svg>' for s in LEMBAR]
    for n, s in enumerate(svg, 1):
        (DIR / f"lembar-{n}.svg").write_text(s, encoding="utf-8", newline="\n")
    (DIR / "skematik.html").write_text('<!doctype html><meta charset="utf-8"><title>Skematik RVM JelantahSync</title><style>@page{size:420mm 297mm;margin:0}body{margin:0}svg{display:block;break-after:page}svg:last-child{break-after:auto}</style>' + "".join(svg), encoding="utf-8", newline="\n")
    tab = []
    for nama, pin in (("ESP32 (U1)", ESP_KIRI + ESP_KANAN), ("MCP23017 (U14)", MCP_KIRI + MCP_KANAN)):
        tab += [f"### {nama}", "", "| Pin | Jalur | Disambung ke | Status |", "|---|---|---|---|"]
        for _, nm, j in pin:
            if j and j not in DAYA:
                ke = sorted(set(NET[j.rstrip("*")]) - {"U1" if "ESP" in nama else "U14"})
                tab.append(f"| {nm} | {j.rstrip('*')} | {', '.join(ke)} | {'Usulan' if j.endswith('*') or 'MCP' in nama else 'Sama dengan firmware'} |")
        tab.append("")
    a, z = "<!-- tabel:awal -->", "<!-- tabel:akhir -->"
    f = DIR / "README.md"
    s = f.read_text(encoding="utf-8")
    f.write_text(s[:s.index(a)] + a + "\n" + "\n".join(tab) + z + s[s.index(z) + len(z):], encoding="utf-8", newline="\n")


if __name__ == "__main__":
    main()
