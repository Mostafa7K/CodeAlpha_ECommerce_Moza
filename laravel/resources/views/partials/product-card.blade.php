          <div class="product-card">
            <a href="{{ route('products.show', $product) }}" class="product-card-media">
              <img src="{{ $product->image }}" alt="{{ $product->name }}" loading="lazy" />
            </a>
            <div class="product-card-body">
              <div class="product-card-title-row">
                <a href="{{ route('products.show', $product) }}">
                  <h3 class="product-card-title">{{ $product->name }}</h3>
                </a>
                <span class="product-card-price">{{ \App\Support\Money::format($product->price) }}</span>
              </div>
              <p class="product-card-desc">{{ $product->description }}</p>
              <div class="product-card-meta">
                @include('partials.stock-badge', ['stock' => $product->stock])
                <span class="badge badge-outline">{{ $product->burn_time }}</span>
              </div>
            </div>
            <div class="product-card-actions">
              <a href="{{ route('products.show', $product) }}" class="btn btn-outline btn-block">View Details</a>
              <button
                class="btn btn-primary btn-block add-to-cart-btn"
                data-id="{{ $product->id }}"
                @disabled($product->stock <= 0)
              >
                {{ $product->stock <= 0 ? 'Out of Stock' : 'Add to Cart' }}
              </button>
            </div>
          </div>
