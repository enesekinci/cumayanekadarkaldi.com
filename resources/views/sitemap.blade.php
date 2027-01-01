{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($groups as $group)
@foreach($group as $path)
<url><loc>{{ \App\Support\SitePages::absolute($path) }}</loc>@if(count($group) > 1)@foreach($group as $lang => $alternate)<xhtml:link rel="alternate" hreflang="{{ $lang }}" href="{{ \App\Support\SitePages::absolute($alternate) }}"/>@endforeach @endif</url>
@endforeach
@endforeach
</urlset>
