---
type: added
---
Firebase Cloud Messaging as a notification channel, under `Notifications` > `Firebase`, in the API, and in the MCP server

- Alerts go to a topic or a device token of your Firebase project, sent with a service account key that is stored encrypted and never shown again
- Each message carries the event, the buttons, and the webhook payload as data, so an app can open the matching page itself
