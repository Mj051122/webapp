@php
    $fallbackProducts = collect([
        [
            'name' => 'Classic Streak Burger',
            'price' => 79,
            'image_url' => 'https://cdn-icons-png.flaticon.com/512/3075/3075977.png',
            'category_id' => 'burgers',
            'description' => 'Signature burger with fresh greens and house sauce.',
            'is_bestseller' => true,
            'is_sulit' => false,
        ],
        [
            'name' => '2pc Fried Chicken',
            'price' => 99,
            'image_url' => 'https://cdn-icons-png.flaticon.com/512/1046/1046751.png',
            'category_id' => 'chicken',
            'description' => 'Crispy chicken served hot with rich gravy.',
            'is_bestseller' => true,
            'is_sulit' => false,
        ],
        [
            'name' => 'Chicken Rice Meal',
            'price' => 109,
            'image_url' => 'https://cdn-icons-png.flaticon.com/512/2515/2515183.png',
            'category_id' => 'rice',
            'description' => 'A filling rice meal prepared for quick service.',
            'is_bestseller' => true,
            'is_sulit' => true,
        ],
        [
            'name' => 'Mango Shake',
            'price' => 69,
            'image_url' => 'https://cdn-icons-png.flaticon.com/512/2405/2405506.png',
            'category_id' => 'drinks',
            'description' => 'Cool mango drink for a fresh finish.',
            'is_bestseller' => true,
            'is_sulit' => false,
        ],
    ]);

    $categoryNames = collect($categories ?? [])->mapWithKeys(function ($category) {
        return [(string) data_get($category, 'key') => data_get($category, 'name', 'Menu Favorite')];
    });

    $favoriteProducts = collect($products ?? [])
        ->filter(fn ($product) => (bool) data_get($product, 'is_bestseller'))
        ->take(8)
        ->values();

    if ($favoriteProducts->isEmpty()) {
        $favoriteProducts = $fallbackProducts;
    }

    $carouselProducts = $favoriteProducts->map(function ($product) use ($categoryNames) {
        $categoryKey = (string) data_get($product, 'category_id', '');

        return [
            'name' => data_get($product, 'name', 'HIGH STREAK Favorite'),
            'price' => (float) data_get($product, 'price', 0),
            'image_url' => data_get($product, 'image_url') ?: 'https://cdn-icons-png.flaticon.com/512/3075/3075977.png',
            'category' => $categoryNames->get($categoryKey, data_get($product, 'category.name', 'Menu Favorite')),
            'description' => data_get($product, 'description', 'Prepared fresh for HIGH STREAK guests.'),
            'is_bestseller' => (bool) data_get($product, 'is_bestseller', false),
            'is_sulit' => (bool) data_get($product, 'is_sulit', false),
        ];
    });

    $loopProducts = $carouselProducts->concat($carouselProducts);
@endphp

<section class="customer-carousel" aria-labelledby="customerFavoritesTitle">
  <div class="customer-carousel-head">
    <div>
      <span class="landing-section-kicker">Customer Favorites</span>
      <h2 id="customerFavoritesTitle">Popular picks moving fast today</h2>
    </div>
    <span class="customer-carousel-pill"><i class="fas fa-chart-line"></i> Live menu highlights</span>
  </div>

  <div class="customer-marquee" aria-label="Auto-scrolling customer favorite products">
    <div class="customer-marquee-track">
      @foreach($loopProducts as $product)
        <article class="customer-favorite-card">
          <div class="favorite-image-wrap">
            <img
              src="{{ $product['image_url'] }}"
              alt="{{ $product['name'] }}"
              loading="lazy"
              onerror="this.src='https://cdn-icons-png.flaticon.com/512/3075/3075977.png'"
            >
          </div>
          <div class="favorite-card-shade"></div>
          <div class="favorite-card-info">
            <span class="favorite-category">{{ $product['category'] }}</span>
            <h3>{{ $product['name'] }}</h3>
            <p>{{ $product['description'] }}</p>
            <div class="favorite-card-meta">
              <strong>&#8369;{{ number_format($product['price'], 2) }}</strong>
              <span>
                @if($product['is_bestseller'])
                  Best Seller
                @elseif($product['is_sulit'])
                  Value Pick
                @else
                  Customer Pick
                @endif
              </span>
            </div>
          </div>
        </article>
      @endforeach
    </div>
  </div>
</section>
