# Using VideoFlowEngine with this starter

The starter's lessons play a public sample clip so you can try every access level without an account. This guide shows how to replace it with **your own videos**.

[VideoFlowEngine](https://wordpress.org/plugins/videoflowengine-hls-streaming/) is a managed video hosting service with a WordPress plugin. You upload a video in your WordPress dashboard, it is encoded to adaptive streaming (360p to 1080p) and delivered from a CDN, and you show it with a shortcode.

## 1. Set up VideoFlowEngine (about 3 minutes)

1. In WordPress, go to *Plugins → Add New*, search for **VideoFlowEngine HLS Streaming**, install and activate it.
2. Go to *VideoFlowEngine → Settings* and click **Connect to VideoFlowEngine**. A consent screen lists exactly what data is sent. Confirming creates your account and a free API key in one step. No credit card is needed.
3. Open the **VideoFlowEngine** menu and upload a video (MP4, MOV, AVI, MKV, WebM and most other common formats; up to 60 minutes and 2 GB per file).
4. Wait for the "Your video is ready" message. Encoding takes a few moments, depending on the length of the video.

## 2. Get the shortcode

In the video list, click **Copy shortcode**. It looks like this:

```
[vfhls_player id="123"]
```

The number is your video's ID. There is also a **Copy URL** button for the stream address. **Use the shortcode, not the URL** (see "Who can watch" below).

## 3. Put the video in a lesson

| Your learning system | What to do in the lesson |
|---|---|
| **Tutor LMS** | Set the lesson's video source to **Shortcode** and paste the shortcode. |
| **LifterLMS** | Add a **Shortcode** block to the lesson content and paste the shortcode. |
| **Sensei LMS** | Add a **Shortcode** block to the lesson content and paste the shortcode. |
| **LearnPress** | Add a **Shortcode** block to the lesson content and paste the shortcode. |

To replace the sample video in this starter, open each demo lesson, find the existing shortcode and swap the `id` for your own video's ID.

The same shortcode works on any page or post, and in other LMS plugins that accept WordPress shortcodes.

## 4. Choose who can watch

For each video, open the VideoFlowEngine screen and set **Who can watch**:

- **Everyone**
- **Logged-in users**
- **A WordPress user role**, such as the **Pro Student** role this starter creates

People who are not allowed see a short message instead of the player. This is how the three demo lessons work: the free lesson is set to Everyone, the second to Logged-in users, and the third to the Pro Student role.

**Paste the shortcode, not the stream address.** A pasted stream address skips "Who can watch", so anyone who can open the lesson can watch it.

## 5. What it costs

- Every install includes **30 free encoding minutes**, with no credit card.
- When you need more, you buy a one-time credit pack. One credit is one minute of video encoded. Credits never expire. Current packs and prices are on the [pricing page](https://videoflowengine.com/pricing).
- **Playback is free.** Watching a video never uses credits.
- If you run out of credits, new uploads pause until you buy another pack. Videos you already encoded keep playing.

## Troubleshooting

| What you see | What to try |
|---|---|
| "Encoding your video..." | It is still being processed. Reload in a minute. |
| "Encoding failed" | Upload the file again. If it keeps failing, contact support. |
| "Log in to watch this video" | The video is set to Logged-in users or a role. Log in as an allowed user, or change **Who can watch**. |
| "You do not have access to this video" | You are logged in, but your role is not allowed for this video. |
| The shortcode shows as plain text, or nothing appears | Put it in a **Shortcode** block (or in Tutor LMS's **Shortcode** video source) and check that the video ID is correct. |

## Limits

VideoFlowEngine controls who your site shows a video to. It is **not** DRM or piracy protection: someone who is allowed to watch can still copy the stream address.

## More help

- [Getting started on the website](https://videoflowengine.com/docs/getting-started)
- [Support](https://videoflowengine.com/support), or [contact us](https://videoflowengine.com/contact) if you need help setting up your course website
- [The plugin on WordPress.org](https://wordpress.org/plugins/videoflowengine-hls-streaming/)
- Back to the [starter README](README.md)
