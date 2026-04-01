@include('backend.dashboard.component.breadcrumb', ['title' => $config['seo']['delete']['title'] ?? ($config['seo']['index']['title'] ?? __('Delete Product'))])
@include('backend.dashboard.component.formError')
<form action="{{ route('product.destroy', $product->id) }}" method="post" class="box">
   @include('backend.dashboard.component.destroy', ['model' => $product])
</form>
