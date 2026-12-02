<?php

declare(strict_types=1);

namespace Lirandzu\Services;

use PDO;

final class FinancialRules
{
    public static function snapshot(PDO $pdo, int $providerId, int $categoryId, string $amount): array
    {
        $statement = $pdo->prepare("SELECT id,name,commission_percent,fixed_deal_fee,currency FROM commission_rules WHERE is_active=1 AND (effective_from IS NULL OR effective_from<=NOW()) AND (effective_until IS NULL OR effective_until>=NOW()) AND (provider_id=:provider OR provider_id IS NULL) AND (category_id=:category OR category_id IS NULL) ORDER BY (provider_id IS NOT NULL) DESC,(category_id IS NOT NULL) DESC,id DESC LIMIT 1");
        $statement->execute(['provider' => $providerId, 'category' => $categoryId]);
        $rule = $statement->fetch();
        if (!$rule) return ['rule_id' => null, 'name' => 'Sem cobrança ativa', 'percent' => '0.000', 'fixed_deal_fee' => '0.00', 'currency' => 'MZN', 'commission_due' => '0.00'];
        $percent = (float) $rule['commission_percent'];
        $fixed = (float) $rule['fixed_deal_fee'];
        $due = round(((float) $amount * $percent / 100) + $fixed, 2);
        return ['rule_id' => (int) $rule['id'], 'name' => $rule['name'], 'percent' => (string) $rule['commission_percent'], 'fixed_deal_fee' => (string) $rule['fixed_deal_fee'], 'currency' => (string) $rule['currency'], 'commission_due' => number_format($due, 2, '.', '')];
    }
}
