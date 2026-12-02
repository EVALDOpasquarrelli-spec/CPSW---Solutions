<?php

declare(strict_types=1);

namespace Lirandzu\Controllers;

use Lirandzu\Core\View;
use Lirandzu\Services\ContactGuard;
use RuntimeException;

final class PublicController
{
    private function categories(): array
    {
        try { return db()->query('SELECT id,name,slug FROM service_categories WHERE is_active=1 ORDER BY sort_order,name')->fetchAll(); }
        catch (\Throwable) { return require dirname(__DIR__, 2) . '/config/categories.php'; }
    }

    public function home(): void
    {
        $featured = [];
        try {
            $featured = db()->query("SELECT p.id,p.business_name,p.slug,p.general_location,p.public_description,c.name AS category_name FROM providers p JOIN service_categories c ON c.id=p.primary_category_id WHERE p.status='approved' AND p.featured=1 ORDER BY p.business_name LIMIT 3")->fetchAll();
        } catch (\Throwable) {}
        $featured = array_values(array_filter($featured, fn(array $item): bool => $this->publicFieldsSafe($item)));
        View::render('public/home', ['featured' => $featured, 'categories' => array_slice($this->categories(), 0, 6)]);
    }

    public function services(): void { View::render('public/services', ['categories' => $this->categories()]); }

    public function providers(): void
    {
        $items = db()->query("SELECT p.id,p.business_name,p.slug,p.general_location,p.public_description,c.name AS category_name FROM providers p JOIN service_categories c ON c.id=p.primary_category_id WHERE p.status='approved' ORDER BY p.featured DESC,p.business_name")->fetchAll();
        $items = array_values(array_filter($items, fn(array $item): bool => $this->publicFieldsSafe($item)));
        View::render('public/providers', ['providers' => $items]);
    }

    public function provider(string $slug): void
    {
        $query = db()->prepare("SELECT p.id,p.business_name,p.slug,p.general_location,p.public_description,p.experience_years,c.name AS category_name FROM providers p JOIN service_categories c ON c.id=p.primary_category_id WHERE p.slug=:slug AND p.status='approved' LIMIT 1");
        $query->execute(['slug' => $slug]);
        $provider = $query->fetch();
        if (!$provider || !$this->publicFieldsSafe($provider)) { http_response_code(404); View::render('errors/404'); return; }
        $services = db()->prepare('SELECT title,description,price_from,currency FROM provider_services WHERE provider_id=:id AND is_public=1 ORDER BY title');
        $services->execute(['id' => $provider['id']]);
        $portfolio = db()->prepare("SELECT id,title,alt_text FROM provider_portfolio WHERE provider_id=:id AND visibility='public' ORDER BY created_at DESC");
        $portfolio->execute(['id' => $provider['id']]);
        $serviceRows = array_values(array_filter($services->fetchAll(), fn(array $row): bool => !$this->hasContactInFields($row, ['title', 'description'])));
        $portfolioRows = array_values(array_filter($portfolio->fetchAll(), fn(array $row): bool => !$this->hasContactInFields($row, ['title', 'alt_text'])));
        View::render('public/provider', ['provider' => $provider, 'services' => $serviceRows, 'portfolio' => $portfolioRows]);
    }

    public function portfolioImage(string $id): void
    {
        $query = db()->prepare("SELECT pp.stored_path FROM provider_portfolio pp JOIN providers p ON p.id=pp.provider_id WHERE pp.id=:id AND pp.visibility='public' AND p.status='approved' LIMIT 1");
        $query->execute(['id' => (int) $id]);
        $path = $query->fetchColumn();
        if (!$path || str_contains((string) $path, '..')) { http_response_code(404); exit; }
        $file = rtrim((string) config('storage_private'), '/') . '/' . $path;
        if (!is_file($file)) { http_response_code(404); exit; }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file) ?: 'application/octet-stream';
        if (!str_starts_with($mime, 'image/')) { http_response_code(404); exit; }
        header('Content-Type: ' . $mime);
        header('Cache-Control: public, max-age=3600');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($file));
        readfile($file);
    }

    private function publicFieldsSafe(array $row): bool
    {
        return !$this->hasContactInFields($row, ['business_name', 'general_location', 'public_description']);
    }

    private function hasContactInFields(array $row, array $fields): bool
    {
        foreach ($fields as $field) {
            if (ContactGuard::containsPrivateContact((string) ($row[$field] ?? ''))) return true;
        }
        return false;
    }
}
