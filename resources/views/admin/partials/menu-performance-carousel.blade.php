@php
  $fallbackCards = [
      [
          'name' => 'Classic Streak Burger',
          'category' => 'Burgers',
          'price' => '79.00',
          'image_url' => 'https://cdn-icons-png.flaticon.com/512/3075/3075977.png',
          'badge' => 'Customer Pick',
          'is_bestseller' => false,
          'is_sulit' => false,
      ],
      [
          'name' => '2pc Fried Chicken',
          'category' => 'Chicken Meals',
          'price' => '149.00',
          'image_url' => 'https://cdn-icons-png.flaticon.com/512/1046/1046751.png',
          'badge' => 'Best Seller',
          'is_bestseller' => true,
          'is_sulit' => false,
      ],
      [
          'name' => 'Mango Shake',
          'category' => 'Drinks',
          'price' => '79.00',
          'image_url' => 'https://cdn-icons-png.flaticon.com/512/2405/2405506.png',
          'badge' => 'High Demand',
          'is_bestseller' => false,
          'is_sulit' => false,
      ],
      [
          'name' => 'Sundae',
          'category' => 'Desserts',
          'price' => '49.00',
          'image_url' => 'https://cdn-icons-png.flaticon.com/512/3075/3075931.png',
          'badge' => 'Customer Pick',
          'is_bestseller' => false,
          'is_sulit' => false,
      ],
  ];

  $sourceProducts = collect($products ?? $topProducts ?? $bestSellerCards ?? []);

  $snapshotProducts = $sourceProducts
      ->filter()
      ->map(function ($product) {
          $isSulit = (bool) data_get($product, 'is_sulit', false);
          $isBestSeller = (bool) data_get($product, 'is_bestseller', false);
          $price = data_get($product, 'price', '0.00');

          return [
              'name' => data_get($product, 'name', 'Menu Item'),
              'category' => data_get($product, 'category.name') ?? data_get($product, 'category') ?? data_get($product, 'category_name', 'Menu Item'),
              'price' => is_numeric($price) ? number_format((float) $price, 2) : $price,
              'image_url' => data_get($product, 'image_url') ?: \App\Models\Category::DEFAULT_IMAGE_URL,
              'badge' => data_get($product, 'badge') ?: ($isSulit ? 'Sulit' : ($isBestSeller ? 'Best Seller' : 'Customer Pick')),
              'is_sulit' => $isSulit,
              'is_bestseller' => $isBestSeller,
          ];
      })
      ->values();

  if ($snapshotProducts->isEmpty()) {
      $snapshotProducts = collect($fallbackCards);
  }

  $marqueeProducts = $snapshotProducts->concat($snapshotProducts);
  $title = $title ?? 'Menu Performance Snapshot';
  $subtitle = $subtitle ?? 'High-demand items for shift awareness';
  $context = $context ?? 'Operational Context';
@endphp

<section class="hs-snapshot" aria-label="{{ $title }}">
  <div class="snapshot-head">
    <div>
      <span class="snapshot-kicker">{{ $title }}</span>
      <strong>{{ $subtitle }}</strong>
    </div>
    <span class="snapshot-pill">{{ $context }}</span>
  </div>

  <div class="hs-marquee" aria-label="Auto-scrolling highlighted menu items">
    <div class="hs-marquee-track">
      @foreach($marqueeProducts as $product)
        <article class="hs-hover-card">
          <img
            src="{{ $product['image_url'] }}"
            alt="{{ $product['name'] }}"
            onerror="this.src='{{ \App\Models\Category::DEFAULT_IMAGE_URL }}'"
          >
          <div class="hs-card-info">
            <span class="hs-card-category">{{ $product['category'] }}</span>
            <strong>{{ $product['name'] }}</strong>
            <small>{{ $product['badge'] }} &middot; &#8369;{{ $product['price'] }}</small>
          </div>
          @if($product['is_bestseller'] || strcasecmp($product['badge'], 'Best Seller') === 0)
            <span class="hs-card-badge">Best Seller</span>
          @elseif($product['is_sulit'] || strcasecmp($product['badge'], 'Sulit') === 0)
            <span class="hs-card-badge is-sulit">Sulit</span>
          @endif
        </article>
      @endforeach
    </div>
  </div>
</section>
