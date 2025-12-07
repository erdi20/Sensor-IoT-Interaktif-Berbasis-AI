#include <WiFi.h>
#include <HTTPClient.h>
#include <time.h>

const char* ssid = "Kamu Nanya";
const char* password = "mbohbdmd";
const char* serverName = "https://alinarusmiza.ftiunwaha.my.id/sensor_erdi/receive_data.php";

const int tubrukanPin = 34;  // PIN SENSOR TUBRUKAN (switch)
int lastState = LOW;
bool wifiConnected = false;

// NTP TIME
const char* ntpServer = "pool.ntp.org";
const long  gmtOffset_sec = 25200;  // WIB
const int   daylightOffset_sec = 0;

void setup() {
  Serial.begin(115200);
  delay(500);

  pinMode(tubrukanPin, INPUT);

  Serial.println("===== SENSOR TUBRUKAN (SWITCH) ESP32 =====");
  Serial.print("Connecting to WiFi: ");
  Serial.println(ssid);

  WiFi.begin(ssid, password);
  int attempts = 0;

  while (WiFi.status() != WL_CONNECTED && attempts < 20) {
    delay(1000);
    Serial.print(".");
    attempts++;
  }

  if (WiFi.status() == WL_CONNECTED) {
    Serial.println("\nWiFi Connected!");
    Serial.print("IP: ");
    Serial.println(WiFi.localIP());
    configTime(gmtOffset_sec, daylightOffset_sec, ntpServer);
    wifiConnected = true;
  } else {
    Serial.println("\nWiFi FAILED. Check SSID/PASSWORD.");
    wifiConnected = false;
  }

  lastState = digitalRead(tubrukanPin);
  Serial.print("Initial switch status: ");
  Serial.println(lastState);
}

void loop() {
  int currentState = digitalRead(tubrukanPin);

  // Trigger hanya ketika berubah dari LOW ➜ HIGH (switch ditekan)
  if (wifiConnected && currentState == HIGH && lastState == LOW) {
    Serial.println("⚠️ TUBRUKAN TERDETEKSI! Mengirim data...");
    sendDataToServer("1");
  }

  lastState = currentState;

  // Check WiFi
  if (WiFi.status() != WL_CONNECTED) {
    wifiConnected = false;
    Serial.println("WiFi Lost.");
  }

  delay(200); // Sensor cepat, cukup delay kecil
}

void sendDataToServer(String statusValue) {
  if (!wifiConnected) {
    Serial.println("WiFi not connected, cannot send.");
    return;
  }

  HTTPClient http;
  http.begin(serverName);
  http.addHeader("Content-Type", "application/x-www-form-urlencoded");

  // Ambil waktu NTP
  struct tm timeinfo;
  String timestampStr = "";

  if (getLocalTime(&timeinfo)) {
    char buffer[25];
    strftime(buffer, sizeof(buffer), "%Y-%m-%d %H:%M:%S", &timeinfo);
    timestampStr = String(buffer);
    Serial.print("Timestamp: ");
    Serial.println(timestampStr);
  } else {
    Serial.println("Failed to get NTP, using server time.");
  }

  // Data POST
  String postData = "status=" + statusValue + "&device_id=ESP32_SWITCH_01";
  if (timestampStr != "") {
    postData += "&timestamp=" + timestampStr;
  }

  int httpCode = http.POST(postData);

  if (httpCode > 0) {
    Serial.printf("HTTP Response: %d\n", httpCode);
    Serial.println("Server says:");
    Serial.println(http.getString());
  } else {
    Serial.printf("HTTP Error: %s\n", http.errorToString(httpCode).c_str());
  }

  http.end();
}
