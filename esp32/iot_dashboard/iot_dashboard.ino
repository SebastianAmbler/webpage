/* ============================================================================
 * iot_dashboard.ino  —  ESP32 firmware for the PHP + MySQL IoT dashboard
 *
 * What it does:
 *   UPLOAD  every UPLOAD_INTERVAL ms it reads the 2 switches + LDR and POSTs
 *           them as JSON to api_receive.php (authorized with X-API-KEY).
 *           Relay fields are omitted, so the server carries the last relay
 *           states forward automatically.
 *   POLL    every POLL_INTERVAL ms it GETs api_relay.php, reads ry1..ry5 from
 *           the JSON, and drives the 5 relay pins to match the dashboard.
 *
 * Required library (install via Arduino IDE -> Library Manager):
 *   - ArduinoJson  (v7 API used below; v6 also works, see note at parseRelays)
 *   Board package:  "esp32" by Espressif (Boards Manager)
 *
 * Wiring notes:
 *   - Relays:  GPIO 16,17,18,19,23  (any output-capable pins)
 *   - Switches: GPIO 32,33 with INPUT_PULLUP -> wire switch to GND.
 *               Pressed reads LOW, so we invert to report 1 = PRESSED.
 *   - LDR:      GPIO 34 (ADC1, input-only). Wire as a divider: 3V3 -- LDR --
 *               node(GPIO34) -- 10k -- GND.  ESP32 ADC is 12-bit -> 0..4095.
 *   - If your relay board is ACTIVE-LOW (most blue relay modules are), set
 *     RELAY_ACTIVE_LOW to true so "1" energizes the relay.
 * ========================================================================== */

#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>

// ---------------- USER CONFIG — edit these ----------------
const char* WIFI_SSID = "EMB5325";
const char* WIFI_PASS = "cdti12345";

// Base URL of the site (the PC running XAMPP, on your LAN). No trailing slash.
// Find your PC IP with `ipconfig`. Example: http://192.168.1.50/myweb/myweb
const char* SERVER_BASE = "http://192.168.1.112/myweb/myweb";

// Must match API_KEY in db_connect.php
const char* API_KEY = "CYVCitIJfpgxHWUkA8xV3q7fJmyufbIB5Te5Rabv";

const bool RELAY_ACTIVE_LOW = false;   // set false if your board is active-high

const unsigned long UPLOAD_INTERVAL = 500;  // ms between sensor uploads
const unsigned long POLL_INTERVAL   = 500;  // ms between relay-state polls
// ----------------------------------------------------------

// Pin assignments
const int relayPins[5] = {5, 17, 16, 4, 15};
const int sw1Pin = 34;
const int sw2Pin = 35;
const int ldrPin = 39;   // ADC1 channel, input only

unsigned long lastUpload = 0;
unsigned long lastPoll   = 0;

// Apply a logical state (1 = ON/energized) to a relay pin, honoring polarity.
void writeRelay(int pin, int logicalOn) {
  int level = logicalOn ? HIGH : LOW;
  if (RELAY_ACTIVE_LOW) level = !level;
  digitalWrite(pin, level);
}

void connectWiFi() {
  Serial.printf("Connecting to WiFi \"%s\"", WIFI_SSID);
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASS);
  while (WiFi.status() != WL_CONNECTED) {
    delay(400);
    Serial.print(".");
  }
  Serial.printf("\nConnected. IP: %s\n", WiFi.localIP().toString().c_str());
}

void setup() {
  Serial.begin(115200);
  delay(200);

  for (int i = 0; i < 5; i++) {
    pinMode(relayPins[i], OUTPUT);
    writeRelay(relayPins[i], 0);   // start all relays OFF
  }
  pinMode(sw1Pin, INPUT_PULLDOWN);
  pinMode(sw2Pin, INPUT_PULLDOWN);
  // ldrPin is analog input — no pinMode needed.

  connectWiFi();
}

// ---- Upload switch + LDR readings to api_receive.php ----
void uploadReadings() {
  // Switches wired to GND with pullups: LOW = pressed. Invert to 1 = PRESSED.
  int sw1 = (digitalRead(sw1Pin) == LOW) ? 1 : 0;
  int sw2 = (digitalRead(sw2Pin) == LOW) ? 1 : 0;
  int ldr = analogRead(ldrPin);   // 0..4095

  String body = String("{\"sw1\":") + sw1 +
                ",\"sw2\":" + sw2 +
                ",\"ldr\":" + ldr + "}";

  HTTPClient http;
  http.begin(String(SERVER_BASE) + "/api_receive.php");
  http.addHeader("Content-Type", "application/json");
  http.addHeader("X-API-KEY", API_KEY);
  int code = http.POST(body);
  if (code > 0) {
    Serial.printf("[upload] %d  body=%s\n", code, body.c_str());
  } else {
    Serial.printf("[upload] failed: %s\n", http.errorToString(code).c_str());
  }
  http.end();
}

// ---- Poll api_relay.php and drive the relay pins ----
void pollRelays() {
  HTTPClient http;
  http.begin(String(SERVER_BASE) + "/api_relay.php");   // GET, no key needed
  int code = http.GET();
  if (code == 200) {
    String payload = http.getString();

    // ArduinoJson v7: JsonDocument. (For v6 use: StaticJsonDocument<256> doc;)
    JsonDocument doc;
    DeserializationError err = deserializeJson(doc, payload);
    if (!err) {
      for (int i = 0; i < 5; i++) {
        String key = "ry" + String(i + 1);
        int state = doc[key] | 0;          // default 0 if missing
        writeRelay(relayPins[i], state);
      }
      Serial.printf("[poll] relays <- %s\n", payload.c_str());
    } else {
      Serial.printf("[poll] JSON error: %s\n", err.c_str());
    }
  } else {
    Serial.printf("[poll] HTTP %d\n", code);
  }
  http.end();
}

void loop() {
  if (WiFi.status() != WL_CONNECTED) {
    connectWiFi();
  }

  unsigned long now = millis();

  if (now - lastPoll >= POLL_INTERVAL) {
    lastPoll = now;
    pollRelays();
  }

  if (now - lastUpload >= UPLOAD_INTERVAL) {
    lastUpload = now;
    uploadReadings();
  }
}
