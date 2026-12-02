const screenshots = {
  pos: { file: "03-kasir-pos.png", width: 1440, height: 900, alt: "Cashier workspace with product search and an open order" },
  menu: { file: "05-menu-pelanggan.png", width: 390, height: 844, alt: "Customer menu for Table 01" },
  options: { file: "14-opsi-pelanggan.png", alt: "Product customization and special requests" },
  cart: { file: "15-keranjang-pelanggan.png", alt: "Customer cart and payment method" },
  status: { file: "16-status-pesanan.png", alt: "Order confirmation and status" },
  payment: { file: "06-pembayaran-kasir.png", width: 1440, alt: "Cash payment, numeric keypad and automatic change" },
  sales: { file: "13-laporan.png", width: 1440, alt: "Daily sales and bestselling menu items" },
  stock: { file: "12-stok.png", width: 1440, alt: "Stock movement history" },
  kitchen: { file: "04-antrean-dapur.png", width: 1440, alt: "Kitchen display showing current tickets" }
};

const crops = {
  payment: [686, 188, 452, 599],
  sales: [251, 0, 1189, 693],
  stock: [684, 96, 734, 360],
  kitchen: [0, 0, 739, 478]
};

const drinks = { filename: "cafe-drinks.jpg", grid: 2 };
const food = { filename: "cafe-menu.jpg", grid: 3 };
const photos = {
  blackCoffee: [drinks, 0, 0],
  milkCoffee: [drinks, 1, 0],
  tea: [drinks, 0, 1],
  friedRice: [drinks, 1, 1],
  orange: [food, 0, 0],
  milk: [food, 1, 0],
  eggRice: [food, 2, 0],
  chickenRice: [food, 0, 1],
  snacks: [food, 1, 1],
  chocolateToast: [food, 2, 1],
  cheeseToast: [food, 0, 2]
};

// Coordinates point to photo slots in the original demo screenshots.
const overlays = {
  menu: [
    ["blackCoffee", 12, 218, 178, 151],
    ["milkCoffee", 200, 218, 178, 151],
    ["tea", 12, 544, 178, 150]
  ],
  pos: [
    ["blackCoffee", 354, 228, 165, 112],
    ["milkCoffee", 546, 228, 166, 112],
    ["tea", 739, 228, 165, 112],
    ["orange", 931, 228, 165, 112],
    ["milk", 354, 430, 165, 112],
    ["friedRice", 546, 430, 166, 112],
    ["eggRice", 739, 430, 165, 112],
    ["chickenRice", 931, 430, 165, 112],
    ["snacks", 354, 632, 165, 112],
    ["chocolateToast", 546, 632, 166, 112],
    ["cheeseToast", 739, 632, 165, 112]
  ]
};

function shotImage(shot) {
  const img = document.createElement("img");
  img.src = "../screenshots/" + shot.file;
  img.alt = shot.alt;
  return img;
}

function pct(value, size) {
  return (value / size * 100) + "%";
}

function addPhotos(screen, shot, slots) {
  for (const [name, x, y, width, height] of slots) {
    const [sheet, column, row] = photos[name];
    const photo = document.createElement("span");
    photo.className = "menu-photo";
    photo.style.left = pct(x, shot.width);
    photo.style.top = pct(y, shot.height);
    photo.style.width = pct(width, shot.width);
    photo.style.height = pct(height, shot.height);
    const corner = screen.dataset.screen === "menu" ? "7% 7% 0 0" : "4%";
    photo.style.setProperty("--radius", corner);
    photo.style.setProperty("--sheet", 'url("assets/' + sheet.filename + '")');
    photo.style.setProperty("--grid", sheet.grid * 100 + "%");
    photo.style.setProperty("--tile", pct(column, sheet.grid - 1) + " " + pct(row, sheet.grid - 1));
    screen.append(photo);
  }
}

const requested = new URLSearchParams(location.search).get("slide") || "cover";
const art = document.getElementById(requested) || document.getElementById("cover");
art.classList.add("active");

for (const screen of art.querySelectorAll("[data-screen]")) {
  const key = screen.dataset.screen;
  const shot = screenshots[key];
  screen.append(shotImage(shot));
  if (overlays[key]) addPhotos(screen, shot, overlays[key]);
}

for (const crop of art.querySelectorAll("[data-crop]")) {
  const key = crop.dataset.crop;
  const shot = screenshots[key];
  const [x, y, width, height] = crops[key];
  const img = shotImage(shot);
  crop.style.aspectRatio = width + "/" + height;
  img.style.width = pct(shot.width, width);
  img.style.left = pct(-x, width);
  img.style.top = pct(-y, height);
  crop.append(img);
}
