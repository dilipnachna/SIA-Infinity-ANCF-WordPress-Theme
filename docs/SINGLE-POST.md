# Single-post settings

**Appearance → Customize → Single Post** toggles reading time and sharing independently. Both are on by default. Reading time estimates 200 words per minute, rounded up with a one-minute minimum. The share controls link directly to the selected service; only Copy Link needs inline JavaScript. If browser clipboard access fails, the link is shown for manual copying.

Related Stories keeps topical matches that share a tag first, then fills unused slots from the precise primary category. The existing topical ranker still orders eligible recommendations and category matches. A broad tag alone is not a topical match. Private and password-protected posts, the current post and duplicates are excluded. If there are too few eligible posts in that category, fewer cards are shown. Related cards cannot repeat in More Stories.

Users who can edit a profile and upload media can choose or upload an image under **Users → Profile → Profile image** and save. Choose **Use default avatar** and save to remove the override. The theme honors WordPress avatar settings, with a monogram in the author box when avatars are disabled or unavailable.

| Filter | Default | Arguments |
| --- | --- | --- |
| `sia_ancf_related_posts_count` | 3 (0 disables; max 6) | Count, post ID |
| `sia_ancf_reading_time_wpm` | 200 | Words per minute, post ID |
| `sia_ancf_share_buttons_enabled` | Customizer setting (on) | Boolean, post ID |
