---
description: "Connect Claude, ChatGPT, Gemini or a model on your own computer. AI is optional."
---

# AI

AI is optional. It helps with Copilot, search in plain words, interview questions and summaries.

![AI settings with a local model](/images/ai-settings.webp)

## Connect a provider

1. Open **Administration > AI settings**.
2. Choose the provider.
3. Enter the model and the key.
4. Click **Test connection**.
5. Click **Save**.

| Provider | What you need |
|---|---|
| Anthropic (Claude), OpenAI (ChatGPT), Google Gemini, Mistral, DeepSeek, xAI, Groq, OpenRouter | A key from the provider. Most providers charge you |
| Ollama | A computer that runs [Ollama](https://ollama.com). No key and no cost |
| Other server | The address of a server that works like OpenAI |

## Keep your data on your own computer

With Ollama, your questions and records do not go to another company:

1. Install Ollama on the server.
2. Get a model, for example `ollama pull phi4`.
3. In **AI settings**, choose **Ollama**. The address is usually `http://localhost:11434`.

A small model can give weak answers. Try two or three models.

::: warning
With all other providers, the records that you attach go to that company. Check your privacy rules first.
:::
