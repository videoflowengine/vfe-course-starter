# FlowAcademy: a WordPress course starter with free and paid video lessons

A minimal starting point for a course site: one demo course with a free lesson, a log-in-only lesson and a **Pro students only** lesson.
Made by the developer of [VideoFlowEngine](https://wordpress.org/plugins/videoflowengine-hls-streaming/), the video plugin it uses.

**Want to use your own videos?** Follow [Using VideoFlowEngine with this starter](USING-VIDEOFLOWENGINE.md): connect the plugin, upload, copy the shortcode, set who can watch.

## Pick your learning system
| LMS | Try it live | Status |
|---|---|---|
| **Tutor LMS** | [Open the demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/videoflowengine/vfe-course-starter/main/blueprints/tutor.json) | available |
| **LifterLMS** | [Open the demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/videoflowengine/vfe-course-starter/main/blueprints/lifterlms.json) | available |
| **Sensei LMS** | [Open the demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/videoflowengine/vfe-course-starter/main/blueprints/sensei.json) | available |
| **LearnPress** | [Open the demo](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/videoflowengine/vfe-course-starter/main/blueprints/learnpress.json) | available |

The live demo runs in your browser with WordPress Playground; nothing to install. Log in as `free_student` or `pro_student`, password `demo-student`.

## What you need (all free)
| Plugin / theme | Needed? | Why |
|---|---|---|
| VideoFlowEngine HLS Streaming 1.1.2+ | yes | video and "Who can watch" |
| Tutor LMS, LifterLMS, Sensei LMS or LearnPress | recommended | courses and lessons (without one you still get a demo page) |
| Astra theme | recommended | shows the header menu on course pages (the default WordPress theme does not) |

## Setup (about 5 minutes)
1. On WordPress with PHP 7.4 or newer, first activate the **Astra** theme, then **Tutor LMS**, **LifterLMS**, **Sensei LMS** or **LearnPress** and **VideoFlowEngine HLS Streaming**. Order matters: the starter builds the course and menu from what is active when you turn it on.
2. Download this repository, zip the `vfe-course-starter` folder, and add it under *Plugins → Add New → Upload Plugin*. Activate it.
3. The admin notice shows a link to the demo page and the password for the two test students.
4. Open the demo page in a private window, then log in as `free_student` and as `pro_student` and compare.

On a brand-new site the starter also names it **FlowAcademy**, adds a home page and a short header menu; an existing site keeps its name, home page and menu. Rename it in two lines at the top of the plugin file.

The sample videos play without an account. To use **your own videos**, connect under *VideoFlowEngine → Settings* (30 free encoding minutes),
upload, set **Who can watch**, and paste the shortcode into a lesson.

## Adding your video to a Tutor LMS lesson
In the lesson editor, add a video with the source **Shortcode** and paste `[vfhls_player id="123"]`.

**Use the shortcode for restricted videos.** If you paste the video's `.m3u8` address into "Add from URL" instead, "Who can watch" is ignored and anyone who can open the lesson can watch it.

## Adding your video to a LifterLMS lesson
Open the lesson, add a **Shortcode** block to the lesson content and paste `[vfhls_player id="123"]`.

**Use the shortcode for restricted videos.** The lesson's separate "Video Embed URL" field is an ordinary web embed, so "Who can watch" does not apply to it.

## Adding your video to a Sensei LMS lesson
Open the lesson, add a **Shortcode** block to the lesson content and paste `[vfhls_player id="123"]`.

**Paste the shortcode, not the stream address.** A pasted stream address skips "Who can watch", so anyone who can open the lesson can watch it.

## Adding your video to a LearnPress lesson
Open the lesson, add a **Shortcode** block to the lesson content and paste `[vfhls_player id="123"]`.

**Paste the shortcode, not the stream address.** A pasted stream address skips "Who can watch", so anyone who can open the lesson can watch it.

The full walk-through, including connecting the plugin and who can watch, is in [USING-VIDEOFLOWENGINE.md](USING-VIDEOFLOWENGINE.md).

## Selling access
This starter creates a **Pro Student** role. Give that role to a paying student by hand (*Users → Edit*), or use a membership plugin that assigns
a role on purchase.

## What this does not do
It controls who your site shows a video to. It is **not** DRM or piracy protection: someone allowed to watch can still copy the stream address.

## Removing it
Deactivate and **delete** the starter plugin. It removes its demo content and test students. Do this before launching a real site.

## Need help?
Stuck setting up your course website, or want a hand adding your own videos? [Contact us](https://videoflowengine.com/contact) and tell us which learning system you use and where you got stuck. You can also open an [issue](https://github.com/videoflowengine/vfe-course-starter/issues) on this repository.
