#include <WiFi.h>
#include <HTTPClient.h>
#include <time.h>
#include <WiFiUdp.h>
#include <Adafruit_Sensor.h> // Library sensor umum Adafruit
#include <DHT.h>             // Library spesifik DHT
// --- Konfigurasi WiFi dan Server ---
const char* ssid = "yyy";
const char* password = "12345678";
const char* serverName = "https://melindanovita.ftiunwaha.my.id/sensor_ai/receive_data.php"; 
// --- Konfigurasi Sensor DHT11 ---
#define DHTPIN 34      // Pin digital ESP32 yang terhubung ke data DHT11 (misalnya GPIO 4)
#define DHTTYPE DHT11 // Tipe sensor yang digunakan
DHT dht(DHTPIN, DHTTYPE); // Inisialisasi sensor DHT
// --- Konfigurasi Waktu ---
const char* ntpServer = "pool.ntp.org";
const long  gmtOffset_sec = 25200; // GMT+7
const int   daylightOffset_sec = 0;
bool wifiConnected = false;
unsigned long lastSendMillis = 0;
const long sendInterval = 60000; // Kirim data setiap 60 detik (60000 ms)
void setup() {
  Serial.begin(115200);
  while(!Serial) {
    ; 
  }
  Serial.println("Starting Setup...");
  // Inisialisasi Sensor DHT
  dht.begin();
  Serial.println("DHT Sensor initialized.");
  // Bagian koneksi WiFi (tidak berubah)
  Serial.print("Connecting to WiFi: ");
  Serial.println(ssid);
  WiFi.begin(ssid, password);
  int attempts = 0;
  const int maxAttempts = 20; 
  while (WiFi.status() != WL_CONNECTED && attempts < maxAttempts) {
    delay(1000);
    Serial.print(".");
    attempts++;
  }
  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\nWiFi connected successfully!");
    Serial.print("IP address: ");
    Serial.println(WiFi.localIP());
    configTime(gmtOffset_sec, daylightOffset_sec, ntpServer);
    Serial.println("NTP Time Sync requested...");
    wifiConnected = true; 
  } else {
    Serial.println("\nFAILED to connect to WiFi.");
    wifiConnected = false; 
  }
  Serial.println("Setup complete. Device is ready for data logging.");
}
void loop() {
  // Cek status WiFi secara berkala
  if (WiFi.status() == WL_CONNECTED) {
      wifiConnected = true;
  } else {
      // Coba reconnect jika terputus
      if (wifiConnected) {
          Serial.println("WiFi connection lost. Trying to reconnect...");
          WiFi.reconnect();
          wifiConnected = false;
      }
  }
  // Cek interval pengiriman data
  if (wifiConnected && (millis() - lastSendMillis > sendInterval)) {
    lastSendMillis = millis();
    // Baca sensor DHT11
    float humidity = dht.readHumidity();
    float temperature = dht.readTemperature(); // Membaca suhu dalam Celsius (default)
    // Cek apakah pembacaan berhasil
    if (isnan(humidity) || isnan(temperature)) {
      Serial.println("❌ Gagal membaca dari sensor DHT!");
      return; // Jangan kirim data jika gagal
    }
    Serial.print("✅ Data DHT terbaca: ");
    Serial.print(temperature);
    Serial.print(" °C, ");
    Serial.print(humidity);
    Serial.println(" %RH");
    
    // Kirim data ke server
    sendDataToServer(temperature, humidity);
  }
  if (!wifiConnected) {
    Serial.println("⚠️ WiFi NOT connected. Cannot send data.");
  }
  delay(2000); // Tunggu sebentar sebelum cek lagi
}
// --- FUNGSI BARU UNTUK MENGIRIM DATA SUHU/KELEMBABAN ---
void sendDataToServer(float temperature, float humidity) {
  if (wifiConnected) { 
    Serial.println("Attempting to connect to server...");
    HTTPClient http;
    // Mulai koneksi HTTP
    http.begin(serverName); 
    http.addHeader("Content-Type", "application/x-www-form-urlencoded");
    // Dapatkan waktu saat ini
    struct tm timeinfo;
    String timestampStr = "0000-00-00 00:00:00"; 
    if(getLocalTime(&timeinfo)){
      char timeStr[21];
      strftime(timeStr, sizeof(timeStr), "%Y-%m-%d %H:%M:%S", &timeinfo);
      timestampStr = String(timeStr);
      Serial.println("Timestamp from ESP32: " + timestampStr);
    } else {
      Serial.println("NTP: Failed to obtain time, using server time fallback.");
    }
    // Buat data POST untuk Suhu dan Kelembaban
    String httpRequestData = "temperature=" + String(temperature, 1) + 
                             "&humidity=" + String(humidity, 1) + 
                             "&device_id=ESP32_DHT11_01";
    if(timestampStr != "0000-00-00 00:00:00") {
        httpRequestData += "&timestamp=" + timestampStr;
    }
    int httpResponseCode = http.POST(httpRequestData);
    if (httpResponseCode > 0) {
      Serial.printf("HTTP Response code: %d\n", httpResponseCode);
      String response = http.getString();
      Serial.println("Server Response:");
      Serial.println(response);
    } else {
      Serial.printf("HTTP Error: %s (Code: %d)\n", http.errorToString(httpResponseCode).c_str(), httpResponseCode);
    }
    http.end(); 
  } else {
    Serial.println("Cannot send data: WiFi not connected (in sendDataToServer).");
  }
}
