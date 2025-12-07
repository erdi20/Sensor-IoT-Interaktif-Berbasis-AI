#include <WiFi.h>
#include <HTTPClient.h>
#include <time.h>
#include <WiFiUdp.h>
const char* ssid = "yyy";
const char* password = "12345678";
const char* serverName = "https://erdim.ftiunwaha.my.id/sensor_ai/receive_data.php"; 
const int trigPin = 2;   // Pin untuk mengirim pulsa (Trigger)
const int echoPin = 4;   // Pin untuk menerima pulsa (Echo)
const float DETECTION_THRESHOLD_CM = 50.0; // Ambang batas deteksi: jika objek lebih dekat dari 50 cm
const long MAX_DISTANCE_CM = 400; // Jarak maksimum sensor
const char* ntpServer = "pool.ntp.org";
const long  gmtOffset_sec = 25200; // GMT +7 (WIB)
const int   daylightOffset_sec = 0;
bool wifiConnected = false; 
float lastMeasuredDistance = 0.0; // Menyimpan jarak terakhir
float readUltrasonicDistance() {
  digitalWrite(trigPin, LOW);
  delayMicroseconds(2);
  // Set pin Trigger HIGH selama 10 mikrosekon untuk mengirim pulsa
  digitalWrite(trigPin, HIGH);
  delayMicroseconds(10);
  digitalWrite(trigPin, LOW);
  // Baca durasi pulsa di pin Echo (waktu tempuh bolak-balik)
  long duration = pulseIn(echoPin, HIGH, MAX_DISTANCE_CM * 2 * 29.1 * 2); // Timeout 2x jarak maks
  // Hitung jarak dalam cm
  // Jarak = (Waktu tempuh / 2) * Kecepatan Suara (343 m/s = 0.0343 cm/µs. Inversnya ~ 29.1 µs/cm)
  // Atau lebih sederhana: (duration / 2) / 29.1
  float distanceCm = duration * 0.0343 / 2;

  // Batasi jarak maksimum
  if (distanceCm > MAX_DISTANCE_CM || distanceCm == 0) {
    return MAX_DISTANCE_CM; 
  }
  return distanceCm;
}
void sendDataToServer(String status, float distance) {
  if (wifiConnected) { 
    Serial.println("Attempting to connect to server...");
    HTTPClient http;
    
    http.begin(serverName); 
    http.addHeader("Content-Type", "application/x-www-form-urlencoded");
    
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
    String httpRequestData = "status=" + status + "&distance_cm=" + String(distance, 2) + "&device_id=ESP32_ULTRASONIC_01";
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
void setup() {
  Serial.begin(115200);
  while(!Serial) {
    ; 
  }
  Serial.println("Starting Setup for Ultrasonic Sensor...");
  pinMode(trigPin, OUTPUT); // Trigger pin sebagai Output
  pinMode(echoPin, INPUT);  // Echo pin sebagai Input
  Serial.println("Ultrasonic Pins configured (Trig=OUT, Echo=IN).");
  lastMeasuredDistance = readUltrasonicDistance();
  Serial.print("Initial Distance: ");
  Serial.print(lastMeasuredDistance);
  Serial.println(" cm");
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
    Serial.println("\nFAILED to connect to WiFi after several attempts. Check credentials and network.");
    wifiConnected = false; 
  }
  Serial.println("Setup complete. Device is ready for distance measurement.");
}
void loop() {
  float currentDistance = readUltrasonicDistance();
  Serial.print("Measured Distance: ");
  Serial.print(currentDistance);
  Serial.println(" cm");
  bool currentDetection = (currentDistance <= DETECTION_THRESHOLD_CM);
  bool lastDetection = (lastMeasuredDistance > DETECTION_THRESHOLD_CM); // Hanya log jika ini adalah event baru
  if (wifiConnected && currentDetection && lastDetection) {
    Serial.print("Object detected! Distance (");
    Serial.print(currentDistance, 2);
    Serial.println(" cm) is below threshold! Preparing to send data...");
    sendDataToServer("1", currentDistance); 
  }
  lastMeasuredDistance = currentDistance;
  if (WiFi.status() == WL_CONNECTED) {
      wifiConnected = true;
  } else {
      wifiConnected = false;
      Serial.println("WiFi connection lost. Attempting to reconnect...");
      WiFi.begin(ssid, password);
  }
  if (!wifiConnected) {
      Serial.println("WiFi is NOT connected. Cannot send data.");
  }
  delay(2000); 
}