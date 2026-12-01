# Arduino Project Context & Safety Rules
- Target hardware: ESP32-WROOM-32
- Never hardcode Wi-Fi credentials, API keys, tokens, or personal names in source files. Move them to `secrets.h` and mirror dummy placeholders in `secrets.example.h`.
- Before proposing Git commits, verify `.gitignore` excludes `secrets.h`, `.env`, `build/`, `.pio/`, and compiled binaries (`*.bin`, `*.hex`, `*.elf`).
