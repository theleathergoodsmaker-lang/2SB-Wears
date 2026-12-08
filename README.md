# 2SB Wears – Homepage (local)

Reference image ke mutabiq banaya gaya static homepage.

## Files
- `index.html` – poora page structure
- `css/style.css` – styling (colors, layout, responsive)
- `js/main.js` – mobile menu, cart counter, process carousel, newsletter
- `images/` – photos (Pexels/Unsplash se, royalty-free)
- `serve.cjs` – chhota local server

## Chalane ke 2 tareeqe

**Option A – XAMPP (localhost):**
Apache start karein, phir kholein: `http://localhost/2sb-homepage/`
(yeh folder `C:\xampp\htdocs\2sb-homepage` mein copy ho chuka hai)

**Option B – Node server:**
```
node serve.cjs
```
Phir kholein: `http://127.0.0.1:8080/`

Ya `index.html` ko seedha double-click bhi kar sakte hain.

## Note
Product photos filhaal stock images hain. Jab asli 2SB product photos milen,
`images/` folder mein same naam se replace kar dein – layout khud adjust ho jayega.
