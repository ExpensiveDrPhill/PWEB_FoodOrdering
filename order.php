<?php
require_once __DIR__ . '/cart_lib.php';

$cats = $pdo->query("
    SELECT c.id, c.nama_category, COUNT(i.id) AS n
    FROM categories c
    JOIN items i ON i.category_id = c.id
    GROUP BY c.id, c.nama_category
    ORDER BY c.nama_category
")->fetchAll();

$items = $pdo->query("SELECT * FROM items ORDER BY category_id, nama_menu")->fetchAll();
$by_cat = [];
foreach ($items as $it) $by_cat[$it['category_id']][] = $it;

$page_title = 'Menu';
require __DIR__ . '/order_header.php';
?>
<div class="wrap">
  <div class="hero">
    <h1>What are you having today?</h1>
    <p>Browse the menu, add to your cart, and order right from your table.</p>
  </div>

  <div class="menu-grid">
    <nav class="catrail">
      <h3>Categories</h3>
      <?php foreach ($cats as $c): ?>
        <a href="#cat-<?= (int)$c['id'] ?>"><?= e($c['nama_category']) ?></a>
      <?php endforeach; ?>
    </nav>

    <div>
      <input type="text" id="search" class="search" placeholder="Search the menu…" autocomplete="off">

      <?php foreach ($cats as $c): ?>
        <section class="section" id="cat-<?= (int)$c['id'] ?>" data-cat="<?= e($c['nama_category']) ?>">
          <div class="section-head">
            <h2><?= e($c['nama_category']) ?></h2>
            <span class="n"><?= (int)$c['n'] ?> items</span>
          </div>
          <div class="cards">
            <?php foreach ($by_cat[$c['id']] ?? [] as $it): ?>
              <?php $habis = $it['status'] === 'habis'; ?>
              <article class="card" data-name="<?= e(strtolower($it['nama_menu'])) ?>">
                <?php if ($it['gambar']): ?>
                  <img class="thumb" src="uploads/<?= e($it['gambar']) ?>" alt="<?= e($it['nama_menu']) ?>">
                <?php else: ?>
                  <div class="thumb-fallback"><?= e($it['nama_menu']) ?></div>
                <?php endif; ?>
                <div class="card-body">
                  <div class="name"><?= e($it['nama_menu']) ?></div>
                  <?php if ($it['deskripsi']): ?><div class="desc"><?= e($it['deskripsi']) ?></div><?php endif; ?>
                  <div class="card-foot">
                    <span class="price"><?= rp($it['harga']) ?></span>
                    <?php if ($habis): ?>
                      <span class="badge-habis">Sold out</span>
                    <?php else: ?>
                      <form method="post" action="cart_action.php" style="margin:0">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                        <input type="hidden" name="back" value="order.php">
                        <button class="add" type="submit">Add</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>

      <?php if (!$cats): ?>
        <div class="empty">No menu items yet. Add items from the admin panel.</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
const search = document.getElementById('search');
if (search) search.addEventListener('input', e => {
  const q = e.target.value.toLowerCase().trim();
  document.querySelectorAll('.section').forEach(sec => {
    let visible = 0;
    sec.querySelectorAll('.card').forEach(card => {
      const match = card.dataset.name.includes(q);
      card.style.display = match ? '' : 'none';
      if (match) visible++;
    });
    sec.style.display = visible ? '' : 'none';
  });
});
</script>
<?php require __DIR__ . '/order_footer.php'; ?>
