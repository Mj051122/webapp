@extends('admin.layout')
@section('page-title', 'Menu & Inventory')

@php
  $oldProductForm = old('_product_form');
  $openProductModal = null;

  if ($oldProductForm === 'add') {
      $openProductModal = 'addProductModal';
  } elseif (is_string($oldProductForm) && str_starts_with($oldProductForm, 'edit-')) {
      $openProductModal = 'editProductModal-' . substr($oldProductForm, 5);
  }

  $isOldAddForm = $oldProductForm === 'add';
@endphp

@section('content')

<div class="panel-header">
  <div>
    <h3><i class="fas fa-hamburger"></i> Product Management</h3>
    <p style="color:#999;font-size:.82rem">Manage your menu items</p>
  </div>
  @canany(['create products', 'manage products'])
    <button type="button" class="btn btn-primary btn-sm" onclick="openModal('addProductModal')">
      <i class="fas fa-plus"></i> Add Product
    </button>
  @endcanany
</div>

@if (session('success'))
  <div class="admin-alert admin-alert-success">
    <i class="fas fa-check-circle"></i>
    <span>{{ session('success') }}</span>
  </div>
@endif

@if ($errors->any())
  <div class="admin-alert admin-alert-error">
    <i class="fas fa-circle-exclamation"></i>
    <div>
      <strong>Please check the product details.</strong>
      <ul>
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  </div>
@endif

<div class="product-filter-panel">
  <form method="GET" action="{{ route('admin.products') }}" class="product-filter-form">
    <label class="product-filter-field">
      <span>Category</span>
      <select name="category">
        <option value="all" @selected($selectedCategory === 'all')>All Categories</option>
        @foreach($categories as $category)
          <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>
            {{ $category->name }} ({{ $category->products_count }})
          </option>
        @endforeach
      </select>
    </label>
    <label class="product-filter-field">
      <span>Sort</span>
      <select name="sort">
        <option value="category" @selected($productSort === 'category')>Category Group</option>
        <option value="name" @selected($productSort === 'name')>Product Name</option>
        <option value="price_high" @selected($productSort === 'price_high')>Price High to Low</option>
        <option value="price_low" @selected($productSort === 'price_low')>Price Low to High</option>
      </select>
    </label>
    <button type="submit" class="btn btn-primary btn-sm">
      <i class="fas fa-filter"></i> Apply
    </button>
    <a href="{{ route('admin.products') }}" class="btn btn-outline btn-sm">Reset</a>
  </form>

  <div class="product-category-tabs" aria-label="Quick category filter">
    <a href="{{ route('admin.products', ['category' => 'all', 'sort' => $productSort]) }}" class="{{ $selectedCategory === 'all' ? 'active' : '' }}">
      All <strong>{{ $totalProducts }}</strong>
    </a>
    @foreach($categories as $category)
      <a href="{{ route('admin.products', ['category' => $category->id, 'sort' => $productSort]) }}" class="{{ (string) $selectedCategory === (string) $category->id ? 'active' : '' }}">
        {{ $category->name }} <strong>{{ $category->products_count }}</strong>
      </a>
    @endforeach
  </div>
</div>

<div class="products-table-wrap">
  <table class="data-table">
    <thead>
      <tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Tags</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
    </thead>
    <tbody>
      @php $currentCategoryName = null; @endphp
      @forelse($products as $product)
        @php
          $categoryName = $product->category->name ?? 'Uncategorized';
          $categoryId = $product->category_id;
          $showCategoryDivider = $productSort === 'category' && $currentCategoryName !== $categoryName;
        @endphp

        @if($showCategoryDivider)
          @php $currentCategoryName = $categoryName; @endphp
          <tr class="product-category-row">
            <td colspan="8">
              <div class="product-category-label">
                <span>{{ $categoryName }}</span>
                @if($categoryId)
                  @canany(['create products', 'manage products'])
                    <button
                      type="button"
                      class="product-category-add-btn"
                      data-category-id="{{ $categoryId }}"
                      data-category-name="{{ $categoryName }}"
                    >
                      <i class="fas fa-plus"></i>
                      Add Product
                    </button>
                  @endcanany
                @endif
              </div>
            </td>
          </tr>
        @endif

        <tr>
          <td><img src="{{ $product->image_url ?? 'https://cdn-icons-png.flaticon.com/512/3075/3075977.png' }}" alt="{{ $product->name }}" style="width:48px;height:48px;object-fit:cover;border-radius:8px" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3075/3075977.png'"></td>
          <td>
            <div style="font-weight:600">{{ $product->name }}</div>
            <div style="font-size:.75rem;color:#999">{{ Str::limit($product->description, 40) }}</div>
          </td>
          <td><span class="prod-cat">{{ $product->category->name ?? 'Uncategorized' }}</span></td>
          <td><strong>&#8369;{{ number_format($product->price, 2) }}</strong></td>
          <td>
            @if($product->is_bestseller)<span class="badge badge-orange"><i class="fas fa-star"></i> BEST</span>@endif
            @if($product->is_sulit)<span class="badge badge-red"><i class="fas fa-tag"></i> SULIT</span>@endif
            @if(!$product->is_bestseller && !$product->is_sulit)<span style="color:#ccc">&mdash;</span>@endif
          </td>
          <td>
            <div class="stock-cell">
              <div class="stock-main">
                <strong>{{ number_format($product->stock_quantity) }}</strong>
                @if($product->isOutOfStock())
                  <span class="stock-badge stock-badge-out">Out of Stock</span>
                @elseif($product->isLowStock())
                  <span class="stock-badge stock-badge-low">Low Stock</span>
                @else
                  <span class="stock-badge stock-badge-good">In Stock</span>
                @endif
              </div>
              @can('manage stock')
                <form method="POST" action="{{ route('admin.products.restock', $product) }}" class="stock-restock-form">
                  @csrf
                  @method('PATCH')
                  <input type="number" name="quantity" value="10" min="1" step="1" aria-label="Restock quantity for {{ $product->name }}">
                  <input type="text" name="reason" value="Manual restock" aria-label="Restock reason for {{ $product->name }}" style="max-width:120px">
                  <button type="submit" title="Restock {{ $product->name }}">
                    <i class="fas fa-plus"></i>
                  </button>
                </form>
              @endcan
            </div>
          </td>
          <td>
            @if($product->is_available)
              <span class="badge" style="background:#dcfce7;color:#16a34a">ACTIVE</span>
            @else
              <span class="badge" style="background:#fee2e2;color:#dc2626">INACTIVE</span>
            @endif
          </td>
          <td>
            <div style="display:flex;gap:6px">
              @canany(['edit products', 'manage products'])
                <button type="button" class="btn btn-outline btn-sm" title="Edit product" onclick="openModal('editProductModal-{{ $product->id }}')"><i class="fas fa-edit"></i></button>
              @endcanany
              @canany(['delete products', 'manage products'])
                <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}" onsubmit="return confirm('Delete this product?')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm" style="background:#fee2e2;color:#dc2626;border:none" title="Delete product"><i class="fas fa-trash"></i></button>
                </form>
              @endcanany
              @cannot('edit products')
                @cannot('manage products')
                  @cannot('delete products')
                    <span style="color:#ccc">&mdash;</span>
                  @endcannot
                @endcannot
              @endcannot
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="8" style="text-align:center;padding:40px;color:#bbb">No products yet.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

{{-- Add Product Modal --}}
@canany(['create products', 'manage products'])
<div id="addProductModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="addProductTitle">
  <div class="modal-box">
    <div class="modal-head">
      <h2 id="addProductTitle">Add Product</h2>
      <button type="button" class="modal-close" onclick="closeModal('addProductModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
      @csrf
      <input type="hidden" name="_product_form" value="add">

      <div class="form-group">
        <label class="form-label">Product Name</label>
        <input type="text" name="name" class="form-input" value="{{ $isOldAddForm ? old('name') : '' }}" required>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-input form-textarea">{{ $isOldAddForm ? old('description') : '' }}</textarea>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Price (&#8369;)</label>
          <input type="number" name="price" class="form-input" min="0" step="0.01" value="{{ $isOldAddForm ? old('price') : '' }}" required>
        </div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="category_id" id="addProductCategorySelect" class="form-input form-select" required>
            <option value="">Select category</option>
            @foreach($categories as $cat)
              <option value="{{ $cat->id }}" @selected($isOldAddForm && (string) old('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
            @endforeach
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Stock Quantity</label>
          <input type="number" name="stock_quantity" class="form-input" min="0" step="1" value="{{ $isOldAddForm ? old('stock_quantity', 50) : 50 }}" required>
        </div>
        <div class="form-group">
          <label class="form-label">Low Stock Alert</label>
          <input type="number" name="low_stock_threshold" class="form-input" min="0" step="1" value="{{ $isOldAddForm ? old('low_stock_threshold', 5) : 5 }}" required>
        </div>
      </div>
      <input type="hidden" name="stock_reason" value="Initial product stock">
      <div class="form-group">
        <label class="form-label">Upload Product Image</label>
        <div class="image-upload-field" data-image-upload>
          <div class="image-upload-preview is-empty" data-image-preview data-current-src="">
            <img src="" alt="Product image preview" hidden>
            <div class="image-upload-placeholder" data-image-placeholder>
              <i class="fas fa-image"></i>
              <span>Preview</span>
            </div>
            <span class="image-upload-status" data-image-status>New image</span>
          </div>
          <div class="image-upload-controls">
            <label class="image-upload-button">
              <i class="fas fa-upload"></i>
              <span>Choose Image</span>
              <input type="file" name="image_file" accept="image/png,image/jpeg,image/webp,image/gif" data-image-input>
            </label>
            <button type="button" class="image-upload-reset" data-image-clear>Clear</button>
            <span class="image-upload-filename" data-image-filename>No file selected</span>
          </div>
        </div>
        <small style="display:block;color:#888;font-size:.74rem;margin-top:5px">Accepted: JPG, PNG, WEBP, or GIF up to 4MB.</small>
      </div>
      <div class="form-group">
        <label class="form-label">Image URL</label>
        <input type="text" name="image_url" class="form-input" value="{{ $isOldAddForm ? old('image_url') : '' }}" placeholder="https://example.com/product.png">
        <small style="display:block;color:#888;font-size:.74rem;margin-top:5px">Optional fallback. Uploaded image is used first.</small>
      </div>
      <div class="form-row" style="flex-wrap:wrap;gap:12px">
        <label class="toggle-label">
          <span class="toggle">
            <input type="hidden" name="is_bestseller" value="0">
            <input type="checkbox" name="is_bestseller" value="1" @checked($isOldAddForm && (bool) old('is_bestseller'))>
            <span class="toggle-slider"></span>
          </span>
          Best Seller
        </label>
        <label class="toggle-label">
          <span class="toggle">
            <input type="hidden" name="is_sulit" value="0">
            <input type="checkbox" name="is_sulit" value="1" @checked($isOldAddForm && (bool) old('is_sulit'))>
            <span class="toggle-slider"></span>
          </span>
          Sulit Deal
        </label>
        <label class="toggle-label">
          <span class="toggle">
            <input type="hidden" name="is_available" value="0">
            <input type="checkbox" name="is_available" value="1" @checked($isOldAddForm ? (bool) old('is_available') : true)>
            <span class="toggle-slider"></span>
          </span>
          Available
        </label>
      </div>
      <div class="modal-actions mt-3">
        <button type="button" class="btn btn-outline" onclick="closeModal('addProductModal')">Cancel</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Product</button>
      </div>
    </form>
  </div>
</div>
@endcanany

{{-- Edit Product Modals --}}
@canany(['edit products', 'manage products'])
@foreach($products as $product)
  @php
    $editFormKey = 'edit-' . $product->id;
    $isOldEditForm = $oldProductForm === $editFormKey;
    $selectedCategory = $isOldEditForm ? old('category_id') : $product->category_id;
    $productImagePreview = $product->image_url ?: \App\Models\Category::DEFAULT_IMAGE_URL;
  @endphp
  <div id="editProductModal-{{ $product->id }}" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="editProductTitle-{{ $product->id }}">
    <div class="modal-box">
      <div class="modal-head">
        <h2 id="editProductTitle-{{ $product->id }}">Edit Product</h2>
        <button type="button" class="modal-close" onclick="closeModal('editProductModal-{{ $product->id }}')"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" action="{{ route('admin.products.update', $product->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="_product_form" value="{{ $editFormKey }}">

        <div class="form-group">
          <label class="form-label">Product Name</label>
          <input type="text" name="name" class="form-input" value="{{ $isOldEditForm ? old('name') : $product->name }}" required>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-input form-textarea">{{ $isOldEditForm ? old('description') : $product->description }}</textarea>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Price (&#8369;)</label>
            <input type="number" name="price" class="form-input" min="0" step="0.01" value="{{ $isOldEditForm ? old('price') : $product->price }}" required>
          </div>
          <div class="form-group">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-input form-select" required>
              <option value="">Select category</option>
              @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected((string) $selectedCategory === (string) $cat->id)>{{ $cat->name }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Stock Quantity</label>
            <input type="number" name="stock_quantity" class="form-input" min="0" step="1" value="{{ $isOldEditForm ? old('stock_quantity', $product->stock_quantity) : $product->stock_quantity }}" required>
          </div>
          <div class="form-group">
          <label class="form-label">Low Stock Alert</label>
          <input type="number" name="low_stock_threshold" class="form-input" min="0" step="1" value="{{ $isOldEditForm ? old('low_stock_threshold', $product->low_stock_threshold) : $product->low_stock_threshold }}" required>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Stock Adjustment Reason</label>
        <input type="text" name="stock_reason" class="form-input" value="{{ $isOldEditForm ? old('stock_reason', 'Product stock adjustment') : 'Product stock adjustment' }}" required>
      </div>
      <div class="form-group">
          <label class="form-label">Upload New Product Image</label>
          <div class="image-upload-field" data-image-upload>
            <div class="image-upload-preview" data-image-preview data-current-src="{{ $productImagePreview }}">
              <img
                src="{{ $productImagePreview }}"
                alt="{{ $product->name }} image preview"
                onerror="this.src='{{ \App\Models\Category::DEFAULT_IMAGE_URL }}'"
              >
              <div class="image-upload-placeholder" data-image-placeholder hidden>
                <i class="fas fa-image"></i>
                <span>Preview</span>
              </div>
              <span class="image-upload-status" data-image-status>Current image</span>
            </div>
            <div class="image-upload-controls">
              <label class="image-upload-button">
                <i class="fas fa-upload"></i>
                <span>Choose Image</span>
                <input type="file" name="image_file" accept="image/png,image/jpeg,image/webp,image/gif" data-image-input>
              </label>
              <button type="button" class="image-upload-reset" data-image-clear>Reset</button>
              <span class="image-upload-filename" data-image-filename>Keeping current image</span>
            </div>
          </div>
          <small style="display:block;color:#888;font-size:.74rem;margin-top:5px">Leave blank to keep the current image.</small>
        </div>
      <div class="form-group">
          <label class="form-label">Image URL</label>
          <input type="text" name="image_url" class="form-input" value="{{ $isOldEditForm ? old('image_url') : $product->image_url }}" placeholder="https://example.com/product.png">
          <small style="display:block;color:#888;font-size:.74rem;margin-top:5px">Optional fallback. Uploaded image is used first.</small>
        </div>
        <div class="form-row" style="flex-wrap:wrap;gap:12px">
          <label class="toggle-label">
            <span class="toggle">
              <input type="hidden" name="is_bestseller" value="0">
              <input type="checkbox" name="is_bestseller" value="1" @checked($isOldEditForm ? (bool) old('is_bestseller') : $product->is_bestseller)>
              <span class="toggle-slider"></span>
            </span>
            Best Seller
          </label>
          <label class="toggle-label">
            <span class="toggle">
              <input type="hidden" name="is_sulit" value="0">
              <input type="checkbox" name="is_sulit" value="1" @checked($isOldEditForm ? (bool) old('is_sulit') : $product->is_sulit)>
              <span class="toggle-slider"></span>
            </span>
            Sulit Deal
          </label>
          <label class="toggle-label">
            <span class="toggle">
              <input type="hidden" name="is_available" value="0">
              <input type="checkbox" name="is_available" value="1" @checked($isOldEditForm ? (bool) old('is_available') : $product->is_available)>
              <span class="toggle-slider"></span>
            </span>
            Available
          </label>
        </div>
        <div class="modal-actions mt-3">
          <button type="button" class="btn btn-outline" onclick="closeModal('editProductModal-{{ $product->id }}')">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Product</button>
        </div>
      </form>
    </div>
  </div>
@endforeach
@endcanany

@endsection

@if($openProductModal)
  @push('scripts')
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        openModal(@json($openProductModal));
      });
    </script>
  @endpush
@endif

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('.product-category-add-btn').forEach(button => {
        button.addEventListener('click', function () {
          const categorySelect = document.getElementById('addProductCategorySelect');

          if (categorySelect) {
            categorySelect.value = this.dataset.categoryId || '';
          }

          openModal('addProductModal');
        });
      });

      document.querySelectorAll('[data-image-upload]').forEach(upload => {
        const input = upload.querySelector('[data-image-input]');
        const preview = upload.querySelector('[data-image-preview]');
        const image = preview ? preview.querySelector('img') : null;
        const placeholder = upload.querySelector('[data-image-placeholder]');
        const filename = upload.querySelector('[data-image-filename]');
        const status = upload.querySelector('[data-image-status]');
        const clearButton = upload.querySelector('[data-image-clear]');
        const currentSrc = preview ? (preview.dataset.currentSrc || '') : '';

        const setEmptyPreview = () => {
          if (image) {
            image.src = '';
            image.hidden = true;
          }

          if (placeholder) {
            placeholder.hidden = false;
          }

          if (preview) {
            preview.classList.add('is-empty');
          }

          if (filename) {
            filename.textContent = 'No file selected';
          }

          if (status) {
            status.textContent = 'New image';
          }
        };

        const setCurrentPreview = () => {
          if (!currentSrc) {
            setEmptyPreview();
            return;
          }

          if (image) {
            image.src = currentSrc;
            image.hidden = false;
          }

          if (placeholder) {
            placeholder.hidden = true;
          }

          if (preview) {
            preview.classList.remove('is-empty');
          }

          if (filename) {
            filename.textContent = 'Keeping current image';
          }

          if (status) {
            status.textContent = 'Current image';
          }
        };

        if (!input) {
          return;
        }

        input.addEventListener('change', () => {
          const file = input.files && input.files[0] ? input.files[0] : null;

          if (!file) {
            setCurrentPreview();
            return;
          }

          if (!file.type.startsWith('image/')) {
            input.value = '';
            setCurrentPreview();
            return;
          }

          const reader = new FileReader();
          reader.onload = event => {
            if (image) {
              image.src = event.target.result;
              image.hidden = false;
            }

            if (placeholder) {
              placeholder.hidden = true;
            }

            if (preview) {
              preview.classList.remove('is-empty');
            }

            if (filename) {
              filename.textContent = file.name;
            }

            if (status) {
              status.textContent = 'Selected image';
            }
          };
          reader.readAsDataURL(file);
        });

        if (clearButton) {
          clearButton.addEventListener('click', () => {
            input.value = '';
            setCurrentPreview();
          });
        }
      });
    });
  </script>
@endpush
