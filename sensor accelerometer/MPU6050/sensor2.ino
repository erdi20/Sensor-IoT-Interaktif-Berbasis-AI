#include <WiFi.h>
#include <Wire.h> // Library I2C standar ESP32

// --- KONFIGURASI PIN I2C (MPU-6050) ---
// Pin SDA dan SCL diinisiasi secara eksplisit di sini.
// Sambungkan pin SDA MPU-6050 ke GPIO 21 ESP32.
const int SDA_PIN = 21; 
// Sambungkan pin SCL MPU-6050 ke GPIO 22 ESP32.
const int SCL_PIN = 22; 

// --- KONFIGURASI WIFI ---
const char* ssid = "WIFI_ANDA"; // GANTI DENGAN NAMA JARINGAN WIFI ANDA
const char* password = "PASSWORD_WIFI_ANDA"; // GANTI DENGAN PASSWORD WIFI ANDA

// --- KONFIGURASI SERVER PHP ---
// Pastikan host, port, dan path file PHP sudah benar
const char* host = "fhuiwaha.my.id"; 
const int httpPort = 80; // Default untuk HTTP
const char* phpFile = "/receive_data.php"; 
const char* deviceId = "ESP32_IMU_01"; 

// --- KONFIGURASI MPU-6050 ---
const int MPU_addr = 0x68; // Alamat I2C MPU-6050 (AD0 ke GND)

// Faktor Skala (Default MPU-6050)
const float ACCEL_SCALE = 16384.0; // 16384 LSB/g untuk +/- 2g
const float GYRO_SCALE = 131.0;    // 131.0 LSB/(deg/s) untuk +/- 250 deg/s
const float G_CONSTANT = 9.81; // Konstanta gravitasi untuk konversi ke m/s^2

// Variabel untuk menyimpan data mentah (raw data) 16-bit
int16_t AcX, AcY, AcZ, Tmp, GyX, GyY, GyZ;

WiFiClient client;

// --- FUNGSI I2C & MPU-6050 ---

void setupMPU() {
  // Mengirim data 0 ke register PWR_MGMT_1 (0x6B) untuk membangunkan sensor
  Wire.beginTransmission(MPU_addr);
  Wire.write(0x6B); 
  Wire.write(0);     
  Wire.endTransmission(true);
}

void readMPU() {
  Wire.beginTransmission(MPU_addr);
  Wire.write(0x3B);  // Mulai membaca dari register Akselerometer X High (0x3B)
  Wire.endTransmission(false); 
  Wire.requestFrom(MPU_addr, 14, true); // Meminta 14 byte data (6 sumbu + Suhu)

  // Membaca 14 byte dan menggabungkan High Byte (<< 8) dan Low Byte (16-bit)
  AcX = Wire.read() << 8 | Wire.read(); 
  AcY = Wire.read() << 8 | Wire.read();
  AcZ = Wire.read() << 8 | Wire.read();
  Tmp = Wire.read() << 8 | Wire.read(); 
  GyX = Wire.read() << 8 | Wire.read();
  GyY = Wire.read() << 8 | Wire.read();
  GyZ = Wire.read() << 8 | Wire.read();
}

// --- FUNGSI PENGIRIMAN DATA HTTP ---

void sendData(float ax, float ay, float az, float gx, float gy, float gz) {
  if (!client.connect(host, httpPort)) {
    Serial.println("Koneksi gagal ke server.");
    return;
  }

  // Membuat timestamp dalam format YYYY-MM-DD HH:MM:SS
  String timestamp = String(2000 + year()) + "-" + String(month()) + "-" + String(day()) + " " + String(hour()) + ":" + String(minute()) + ":" + String(second());

  String postData = "device_id=" + String(deviceId) +
                    "&ax=" + String(ax, 2) +
                    "&ay=" + String(ay, 2) +
                    "&az=" + String(az, 2) +
                    "&gx=" + String(gx, 2) +
                    "&gy=" + String(gy, 2) +
                    "&gz=" + String(gz, 2) +
                    "&timestamp=" + timestamp;

  Serial.print("Mengirim: ");
  Serial.println(postData);

  // Mengirim header HTTP POST
  client.print(String("POST ") + phpFile + " HTTP/1.1\r\n" +
               "Host: " + host + "\r\n" +
               "Content-Type: application/x-www-form-urlencoded\r\n" +
               "Content-Length: " + postData.length() + "\r\n" +
               "\r\n" +
               postData);

  // Baca respons dari server
  int responseTimeout = 0;
  while (!client.available() && responseTimeout < 50) { 
    delay(100);
    responseTimeout++;
  }

  if (client.available()) {
    String line = client.readStringUntil('\r'); 
    Serial.print("Kode Respon HTTP: ");
    Serial.println(line);

    String serverResponse = "";
    while (client.available()) {
      serverResponse = client.readStringUntil('\n'); 
    }
    Serial.print("Respon Server: ");
    Serial.println(serverResponse);
  } else {
     Serial.println("Tidak ada respon dari server dalam batas waktu.");
  }

  client.stop();
}

// --- SETUP UTAMA ---

void setup() {
  Serial.begin(115200);
  // Inisiasi I2C dengan PIN yang ditentukan: Wire.begin(SDA_PIN, SCL_PIN)
  Wire.begin(SDA_PIN, SCL_PIN); 
  setupMPU();   // Bangunkan MPU-6050

  // Koneksi WiFi
  WiFi.begin(ssid, password);
  Serial.print("Menghubungkan ke WiFi...");
  while (WiFi.status() != WL_CONNECTED) {
    delay(1000);
    Serial.print(".");
  }
  Serial.println("\nWiFi Terhubung!");
  Serial.print("Alamat IP: ");
  Serial.println(WiFi.localIP());
}

// --- LOOP UTAMA ---

void loop() {
  readMPU(); // Baca data mentah MPU-6050

  // --- Konversi Data Mentah ke Satuan Fisik ---
  
  // Akselerasi dalam m/s^2: (Raw / Skala) * G_CONSTANT
  float ax = (float)AcX / ACCEL_SCALE * G_CONSTANT;
  float ay = (float)AcY / ACCEL_SCALE * G_CONSTANT;
  float az = (float)AcZ / ACCEL_SCALE * G_CONSTANT;

  // Rotasi dalam rad/s: (Raw / Skala) * (PI / 180)
  float gx = (float)GyX / GYRO_SCALE * (PI / 180.0);
  float gy = (float)GyY / GYRO_SCALE * (PI / 180.0);
  float gz = (float)GyZ / GYRO_SCALE * (PI / 180.0);

  // Tampilkan di Serial Monitor
  Serial.print("IMU Data: A(");
  Serial.print(ax, 2); Serial.print(", ");
  Serial.print(ay, 2); Serial.print(", ");
  Serial.print(az, 2); Serial.print(") G(");
  Serial.print(gx, 2); Serial.print(", ");
  Serial.print(gy, 2); Serial.print(", ");
  Serial.print(gz, 2); Serial.println(")");
  
  // Kirim data ke server
  if (WiFi.status() == WL_CONNECTED) {
    sendData(ax, ay, az, gx, gy, gz);
  } else {
    Serial.println("WiFi terputus. Mencoba menghubungkan kembali...");
    WiFi.reconnect();
  }

  delay(4000); // Jeda pengiriman data 4 detik
}