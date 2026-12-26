"""Membuat diagram perkabelan (SVG) dan tabel pin di README.md dari satu data. Jalankan: python docs/perkabelan/buat.py"""
from html import escape
from pathlib import Path

DIR = Path(__file__).parent
# Status: P = pin sama dengan firmware sekarang, U = usulan yang harus dicek tim elektronik.
# Baris: (pin, sinyal di perangkat, status)
ESP_KIRI = [
    ("Load cell 20 kg + HX711", "3,3 V. Kabel load cell berpelindung", [("GPIO16", "DT", "P"), ("GPIO17", "SCK", "P")]),
    ("Pin konduktivitas M4 (2 buah)", "Eksitasi hanya saat dibaca, supaya pin tidak korosi", [("GPIO39", "Bacaan analog, maks 3,3 V", "P"), ("GPIO14", "Eksitasi lewat 10 kΩ", "U")]),
    ("Probe kapasitif + osilator NE555", "5 V. Keluaran dibagi 10 kΩ / 20 kΩ menjadi 3,3 V", [("GPIO36", "Frekuensi", "U")]),
    ("Sensor kekeruhan (mutu)", "Ada di RAB, tidak ada di CAD. Bagi tegangan ke 3,3 V", [("GPIO34", "Analog", "P")]),
    ("Ultrasonik A02YYUW, tangki utama", "3,3 V. Versi keluaran UART", [("GPIO27", "TX sensor (UART1, 9600)", "U")]),
    ("Suhu DS18B20", "3,3 V. Pull-up 4,7 kΩ", [("GPIO33", "Data 1-Wire", "U")]),
    ("Tombol Selesai 22 mm", "Ke 3,3 V. Pull-down 10 kΩ ke GND", [("GPIO35", "Kontak NO", "P")]),
]
ESP_KANAN = [
    ("Jalur I2C", "LCD 20x4 (0x27, 5 V lewat penggeser level), RTC DS3231 (0x68), MCP23017 (0x20)", [("GPIO21", "SDA", "P"), ("GPIO22", "SCL", "P"), ("GPIO13", "INT dari MCP23017", "U")]),
    ("Jalur SPI", "RFID PN532 (mode SPI) dan microSD, keduanya 3,3 V", [("GPIO18", "SCK, dipakai bersama", "P"), ("GPIO23", "MOSI, dipakai bersama", "P"), ("GPIO19", "MISO, dipakai bersama", "P"), ("GPIO32", "SS PN532", "P"), ("GPIO4", "RST PN532", "P"), ("GPIO5", "CS microSD", "U")]),
    ("Modem 4G SIM7600", "Catu 5 V sendiri. Cek level UART modul: 1,8 V atau 3,3 V", [("GPIO26", "RX modem (UART2)", "U"), ("GPIO15", "TX modem (UART2)", "U")]),
    ("Servo diverter DS3218", "Catu 6 V sendiri, GND disatukan", [("GPIO25", "PWM", "P")]),
    ("Relai kanal 1: katup CWX25S", "Modul harus aktif HIGH. Pull-down 10 kΩ", [("GPIO2", "IN1", "P")]),
]
MCP_KIRI = [
    ("Pelampung tangki utama", "Kontak ke GND, pull-up dalam", [("GPB0", "Batas penuh", "U")]),
    ("Pelampung tangki tolak", "Kontak ke GND, pull-up dalam", [("GPB1", "Batas penuh", "U")]),
    ("Pelampung tabung uji", "Kontak ke GND, pull-up dalam", [("GPB2", "Batas luapan", "U")]),
    ("Sensor bocor FSIR02", "3,3 V, di nampan tetes. Cek jenis keluarannya", [("GPB3", "Keluaran digital", "U")]),
    ("Limit switch KW11 (2 buah)", "Kontak ke GND, pull-up dalam", [("GPB4", "Diverter posisi terima", "U"), ("GPB5", "Diverter posisi tolak", "U")]),
    ("Reed switch MC38", "Kontak ke GND, pull-up dalam", [("GPB6", "Tutup corong tertutup", "U")]),
    ("Tombol Batal 22 mm", "Kontak ke GND, pull-up dalam", [("GPA0", "Kontak NO", "U")]),
]
MCP_KANAN = [
    ("Tiga lampu pilot 16 mm", "12 V, lewat penguat ULN2803", [("GPA1", "Lampu 1: hijau", "U"), ("GPA2", "Lampu 2: kuning", "U"), ("GPA3", "Lampu 3: merah", "U")]),
    ("Buzzer panel 22 mm", "12 V, lewat penguat ULN2803", [("GPA4", "Bunyi", "U")]),
    ("Relai kanal 2: kunci solenoid", "12 V, pasang dioda flyback. Pull-down 10 kΩ", [("GPA5", "IN2", "U")]),
    ("Relai kanal 3: daya modem", "Untuk mematikan modem yang macet. Pull-down 10 kΩ", [("GPA6", "IN3", "U")]),
    ("Cadangan", "Relai kanal 4 atau komponen baru, hanya keluaran", [("GPA7", "-", "U"), ("GPB7", "-", "U")]),
]
W, WARNA = 1600, {"P": "#0b6b3a", "U": "#b45309"}


def t(x, y, s, n=15, w=400, c="#14213d", a="start"):
    return f'<text x="{x}" y="{y}" font-size="{n}" font-weight="{w}" fill="{c}" text-anchor="{a}">{escape(s)}</text>'


def kotak(x, y, w, h, isi="#ffffff", garis="#94a3b8", tebal=1.5):
    return f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="6" fill="{isi}" stroke="{garis}" stroke-width="{tebal}"/>'


def kabel(titik, warna, putus=False, tebal=2.5):
    d = " ".join(f"{x},{y}" for x, y in titik)
    return f'<polyline points="{d}" fill="none" stroke="{warna}" stroke-width="{tebal}"' + (' stroke-dasharray="9 6"' if putus else "") + "/>"


def lembar(nama, judul, sub, h, isi):
    svg = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {h}" width="{W}" height="{h}" font-family="Segoe UI, Arial, sans-serif">'
           f'<rect width="{W}" height="{h}" fill="#f8fafc"/>' + t(40, 52, judul, 28, 700) + t(40, 80, sub, 16, 400, "#475569") + "".join(isi) + "</svg>")
    (DIR / nama).write_text(svg, encoding="utf-8", newline="\n")


def sisi(grup, kanan, y0):
    """Satu baris = satu kabel lurus, jadi tidak ada kabel yang bersilangan."""
    out, y = [], y0
    for nama, ket, baris in grup:
        tinggi = 62 + 32 * len(baris)
        x = 1000 if kanan else 40
        out += [kotak(x, y, 560, tinggi), t(x + 16, y + 25, nama, 17, 700), t(x + 16, y + 45, ket, 13, 400, "#475569")]
        for n, (pin, sinyal, st) in enumerate(baris):
            by = y + 72 + 32 * n
            a, b = (900, 1000) if kanan else (600, 700)
            out.append(kabel([(a, by), (b, by)], WARNA[st], st == "U"))
            out.append(t(888 if kanan else 712, by + 5, pin, 14, 700, "#ffffff", "end" if kanan else "start"))
            out.append(t(1016 if kanan else 584, by + 5, sinyal, 14, 400, "#14213d", "start" if kanan else "end"))
        y += tinggi + 14
    return out, y


def sinyal(nama, judul, sub, chip, ket, kiri, kanan, kaki):
    a, ya = sisi(kiri, False, 150)
    b, yb = sisi(kanan, True, 150)
    y = max(ya, yb)
    tengah = [kotak(700, 150, 200, y - 164, "#14213d", "#14213d"), t(800, 175, chip, 17, 700, "#ffffff", "middle"), t(800, 194, ket, 12, 400, "#cbd5e1", "middle")]
    leg = [kabel([(40, 118), (100, 118)], WARNA["P"]), t(110, 123, "Pin sama dengan firmware sekarang", 14),
           kabel([(400, 118), (460, 118)], WARNA["U"], True), t(470, 123, "Usulan, harus dicek tim elektronik", 14)]
    if chip.startswith("MCP"):
        leg = leg[2:]
    akhir = [t(40, y + 22 + 22 * n, s, 14, 400, "#334155") for n, s in enumerate(kaki)]
    lembar(nama, judul, sub, y + 40 + 22 * len(kaki), leg + tengah + a + b + akhir)


def daya():
    AC, DC, V6, V5 = "#b91c1c", "#c2410c", "#7c3aed", "#1d4ed8"
    o = []

    def blok(x, y, w, h, nama, *ket, usul=False):
        o.append(kotak(x, y, w, h, "#fff7ed" if usul else "#ffffff", WARNA["U"] if usul else "#94a3b8"))
        o.append(t(x + 14, y + 26, nama, 16, 700))
        o.extend(t(x + 14, y + 47 + 18 * n, k, 13, 400, "#475569") for n, k in enumerate(ket))

    o += [kotak(24, 110, 1552, 162, "#fef2f2", AC), t(40, 134, "SISI 220 V AC: BAHAYA. Hanya dikerjakan dan diperiksa teknisi listrik.", 16, 700, AC)]
    for a, b in ((270, 330), (570, 630), (870, 930)):
        o.append(kabel([(a, 200), (b, 200)], AC, tebal=4))
    blok(40, 150, 230, 104, "Stop kontak 220 V", "Fasa, netral, dan arde (PE)", "Kabel 3 x 1,5 mm²")
    blok(330, 150, 240, 104, "ELCB 2P 30 mA", "Memutus fasa dan netral", "kalau ada arus bocor")
    blok(630, 150, 240, 104, "MCB 1P 10 A", "Di jalur fasa", "Netral langsung ke catu daya")
    blok(930, 150, 300, 104, "Mean Well LRS-150-12", "220 V AC menjadi 12 V DC", "Maks 12,5 A")
    blok(1270, 150, 290, 104, "Arde (PE)", "Ke badan catu daya, rangka,", "pintu, dan nampan logam")
    o.append(kabel([(1080, 254), (1080, 330)], DC, tebal=4)); o.append(t(1092, 300, "12 V", 14, 700, DC))
    blok(930, 330, 300, 86, "Modul DC-UPS 12 V", "Mengisi aki dan pindah otomatis", "BELUM ADA di CAD", usul=True)
    o.append(kabel([(1230, 372), (1300, 372)], DC, tebal=4))
    blok(1300, 330, 260, 86, "Aki 12 V 7 Ah", "Sekring 10 A di dekat", "kutub positif")
    o.append(kabel([(930, 372), (800, 372), (800, 456)], DC, tebal=4))
    # rel 12 V
    o += [f'<rect x="40" y="456" width="1520" height="14" fill="{DC}"/>', t(40, 446, "Rel 12 V DC (terminal block)", 15, 700, DC)]
    kol = [(40, "Buck 1: 5 V logika", "Sekring 3 A", V5, "Rel 5 V logika", ["ESP32 (pin 5V)", "LCD 20x4", "Modul relai 4 kanal", "Osilator NE555", "3,3 V dari ESP32: sensor,", "RFID, RTC, microSD, MCP23017"]),
           (430, "Buck 2: 5 V modem", "Sekring 3 A", V5, "Khusus modem", ["Lewat relai kanal 3 (kontak NC)", "Modem 4G SIM7600", "Kapasitor 1000 µF di dekat modem"]),
           (820, "Buck 3: 6 V servo", "Sekring 3 A, lewat tombol darurat", V6, "Khusus servo", ["Servo diverter DS3218", "Kapasitor 1000 µF di dekat servo"]),
           (1210, "Aktuator 12 V", "Sekring 5 A, lewat tombol darurat", DC, "Beban 12 V", ["Relai 1: katup CWX25S", "Relai 2: kunci solenoid", "ULN2803: 3 lampu dan buzzer"])]
    for x, nama, sek, c, rel, isi in kol:
        darurat = "darurat" in sek
        o.append(kabel([(x + 175, 470), (x + 175, 640)], DC, tebal=3))
        if darurat:
            o.append(kabel([(x + 175, 640), (x + 175, 672)], DC, tebal=3))
        else:
            o.append(kabel([(x + 175, 640), (x + 175, 672)], DC, tebal=3))
        blok(x, 672, 350, 66, nama, sek)
        o.append(kabel([(x + 175, 738), (x + 175, 780)], c, tebal=3))
        o += [kotak(x, 780, 350, 190), t(x + 14, 806, rel, 15, 700, c)]
        o.extend(t(x + 14, 832 + 22 * n, s, 14) for n, s in enumerate(isi))
    blok(820, 530, 740, 74, "Tombol darurat 22 mm (kontak NC)", "Ditekan: servo, katup, kunci, lampu, dan buzzer mati. ESP32 dan modem tetap menyala untuk mencatat kejadian.")
    kaki = ["Semua GND DC disatukan di satu titik terminal block. Setel tegangan ketiga buck dengan multimeter SEBELUM bebannya disambung.",
            "Kotak oranye: komponen yang belum ada di CAD. Nilai sekring dan ukuran kabel adalah usulan awal, hitung ulang dari arus terukur.",
            "Katup CWX25S punya beberapa versi kabel. Pilih versi yang menutup sendiri saat listrik putus, lalu ikuti label di badannya."]
    o.extend(t(40, 1002 + 22 * n, s, 14, 400, "#334155") for n, s in enumerate(kaki))
    lembar("1-daya.svg", "Perkabelan 1/3: jalur daya", "Mesin RVM JelantahSync. RANCANGAN, belum diuji di alat fisik. Komponen mengikuti CAD.", 1070, o)


def tabel(*grup):
    out = ["| Pin | Perangkat | Sinyal | Status |", "|---|---|---|---|"]
    for g in grup:
        for nama, _, baris in g:
            out += [f"| {p} | {nama} | {s} | {'Sama dengan firmware' if st == 'P' else 'Usulan'} |" for p, s, st in baris]
    return "\n".join(out)


def main():
    pin = [p for g in ((ESP_KIRI, ESP_KANAN), (MCP_KIRI, MCP_KANAN)) for s in g for _, _, b in s for p, _, _ in b]
    assert len(pin) == len(set(pin)), "ada pin yang dipakai dua kali"
    assert len([p for p in pin if p.startswith("GP") and not p.startswith("GPIO")]) == 16
    terlarang = {f"GPIO{n}" for n in (0, 1, 3, 6, 7, 8, 9, 10, 11, 12)}
    assert not terlarang & set(pin), "pin flash, USB, atau boot terpakai"
    masuk = {"GPIO34", "GPIO35", "GPIO36", "GPIO39"}
    assert not masuk & {p for _, _, b in ESP_KANAN for p, _, _ in b}, "pin khusus masukan dipakai sebagai keluaran"
    daya()
    sinyal("2-esp32.svg", "Perkabelan 2/3: ESP32", "Mesin RVM JelantahSync. RANCANGAN, belum diuji di alat fisik. Komponen mengikuti CAD.", "ESP32-DevKitC", "modul WROOM-32", ESP_KIRI, ESP_KANAN,
           ["GPIO34, 35, 36, dan 39 hanya bisa jadi masukan dan tidak punya pull-up dalam. Semua masukan ESP32 maksimal 3,3 V.",
            "GPIO0, 1, 3, dan 12 sengaja kosong karena dipakai saat boot atau USB. GPIO16 dan 17 tidak bisa dipakai kalau modulnya WROVER."])
    sinyal("3-penambah-pin.svg", "Perkabelan 3/3: penambah pin MCP23017", "Mesin RVM JelantahSync. RANCANGAN, belum diuji di alat fisik. MCP23017 dan ULN2803 belum ada di CAD.", "MCP23017", "I2C 0x20, 3,3 V", MCP_KIRI, MCP_KANAN,
           ["SDA ke GPIO21, SCL ke GPIO22, INT ke GPIO13. A0, A1, A2 ke GND. RESET ke 3,3 V lewat 10 kΩ.",
            "GPA7 dan GPB7 hanya untuk keluaran. Saat baru menyala semua pin menjadi masukan, jadi pull-down relai wajib dipasang."])
    awal, akhir = "<!-- tabel:awal -->", "<!-- tabel:akhir -->"
    f = DIR / "README.md"
    s = f.read_text(encoding="utf-8")
    isi = f"{awal}\n### ESP32\n\n{tabel(ESP_KIRI, ESP_KANAN)}\n\n### MCP23017\n\n{tabel(MCP_KIRI, MCP_KANAN)}\n{akhir}"
    f.write_text(s[:s.index(awal)] + isi + s[s.index(akhir) + len(akhir):], encoding="utf-8", newline="\n")


if __name__ == "__main__":
    main()
