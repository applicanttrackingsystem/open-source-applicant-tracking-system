---
description: "Connect optional outside services."
---

# Outside services

These services are optional. Open **Administration > Outside services**.

![Outside services](/images/services.webp)

| Service | What it adds | What you need |
|---|---|---|
| Twilio | SMS to candidates | A Twilio account and a phone number. Twilio charges for each message |
| Hunter | A search for work email addresses | A Hunter key |
| GitHub | More searches in one hour | A free GitHub token |
| Voice to text | Text from spoken interview answers | A key from OpenAI or Groq, your own Whisper server, or a Whisper program on the server |

Click **Save and test** after each change. The app encrypts all keys.

## Use Whisper on your own server

Install a Whisper program. Then add its place to `.env`:

```ini
WHISPER_PATH=/usr/local/bin/whisper
WHISPER_MODELS=/path/to/models
```

The recordings then stay on your server.
