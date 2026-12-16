# Album tamu titip.moment

Direction from the owner: a 3D opening cover, Instagram-inspired photo posts and grid, a Reels destination for videos, notes containing written wishes and voice messages, and a central capture action. Every event uses the palette selected by the administrator.

Design read: a mobile-first keepsake album for event guests, with tactile paper and editorial typography. ENERGY 3 / RHYTHM 2 / MOTION 3.

- The envelope, layered letter, seal, perspective, and opening motion make entering the event feel like opening a personal invitation. These are CSS elements, using actual event names and dates.
- The event's saved colors are the source of truth. Accessible text and action shades are derived from them; Titip Momen keeps its coral identity. Tinta Malam follows its explicitly selected ink palette only inside the guest experience.
- Existing Playfair Display identifies personal messages and the couple; Plus Jakarta Sans keeps navigation, controls, and metadata consistent with the product.
- Desktop places event context beside a readable feed. Mobile concentrates on the album and a safe-area-aware five-position navigation with capture in the center.
- Photos have real feed and grid modes. Video entries have portrait players in Reels. Wishes and voice recordings share Catatan, with separate filters.
- Motion marks opening, selection, and capture. There are no decorative endless loops. Reduced-motion preferences disable choreography.
- Borders reuse the neutral table/card tone. Accent is reserved for primary actions and meaningful selected states.
- All packages support photos, voice messages, and written wishes. The event package determines the available photo layouts and whether guests can send video. See the [default package limits](../README.md#batas-paket-bawaan).
- The camera and microphone start only when a guest activates them. Guests can preview a recording before sending it. Voice messages are limited to 60 seconds. Video duration and file size depend on the package.
- Empty albums remain empty until a guest contributes. Counts are derived from approved contributions. Private events expose no contribution payload to unauthorized guests.

The [November 2026 verification notes](guest-experience-verification.md) describe an earlier build. For the current checks, see [the testing guide](../README.md#sebelum-push). Use the guarded in-memory PHPUnit environment or a dedicated temporary SQLite database for database checks.
