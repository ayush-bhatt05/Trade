<?php

namespace App\Models;

use App\Core\Database;

class Category
{
    public function all(): array
    {
        $categories = Database::query('SELECT * FROM categories')->fetchAll();
        foreach ($categories as &$category) {
            $subs = Database::query('SELECT name FROM subcategories WHERE category_id = ?', [$category['id']])->fetchAll();
            $category['subcategories'] = array_column($subs, 'name');
        }
        return $categories;
    }

    public function active(): array
    {
        return array_values(array_filter($this->all(), fn (array $category): bool => ($category['status'] ?? 'active') === 'active'));
    }

    public function save(array $data): void
    {
        $id = (int) ($data['id'] ?? 0);
        $name = $data['name'];
        $icon = !empty($data['icon']) ? $data['icon'] : 'assets/images/icon/1.png';
        $status = $data['status'] ?? 'active';
        
        if ($id > 0) {
            Database::query('UPDATE categories SET name = ?, icon = ?, status = ? WHERE id = ?', [$name, $icon, $status, $id]);
            Database::query('DELETE FROM subcategories WHERE category_id = ?', [$id]);
        } else {
            Database::query('INSERT INTO categories (name, icon, status) VALUES (?, ?, ?)', [$name, $icon, $status]);
            $id = Database::lastInsertId();
        }
        
        $subNames = array_values(array_filter(array_map('trim', explode(',', $data['subcategories'] ?? ''))));
        foreach ($subNames as $subName) {
            Database::query('INSERT INTO subcategories (category_id, name) VALUES (?, ?)', [$id, $subName]);
        }
    }

    public function delete(int $id): void
    {
        Database::query('DELETE FROM categories WHERE id = ?', [$id]);
    }
}
