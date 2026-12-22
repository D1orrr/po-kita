# Decisions

Newest first. Each entry: what was decided, and why.

## 2026-12: the lecturer's technology recommendations

| Recommendation | Decision | Why |
|---|---|---|
| Convex, Supabase, Firebase or MySQL | **Keep MySQL** | It is on the list. Orders need row locks and transactions so that stock is never oversold. Convex or Firebase would mean rewriting the backend. Stock already refreshes on the page every 30 seconds |
| Localization | **Added** | Buyers and sellers are Indonesian, but the app was English only |
| Real seeder | **Improved** | The seeder had little data and "Placeholder photo" pictures |
| Authentication | **Already complete** | Sign-up, email verification, password reset, two-factor, passkeys, roles and rate limits exist. Google login could be added later, but needs a Google account and keys |
| Bootstrap, Bulma or Material UI | **Not added** | Flux UI already is the component library. A second one would fight with Tailwind over the same styles and make pages heavier |
| Deep linking | **Extended** | Shareable, signed links existed. Changing a link broke the shared ones; now the old link still works, and products have their own link |

"Added", "Improved" and "Extended" are on their own branches until they are merged: see the pull requests.

## 2026-12: design direction

The logo's own orange and navy, and the *nota* (sales receipt) as the visual theme. See [design.md](design.md).
Turned down: plain Swiss-style minimal (too close to what it was) and playful green blocks (no link with the logo).

## 2026-12: a denied Midtrans payment stays pending for a day

On Midtrans' page a buyer can try another card after a refusal, under the same payment. Marking it failed at once lost the later success.

## Earlier

- Buyers have no account: a jastip buyer orders from a link in a chat and will not sign up for it.
- PO-Kita never sends money. Sellers refund by themselves, then mark the order refunded.
- A suspended seller's Midtrans payments are still recorded, because the money has already moved.
