<?php
namespace App\Services;
final class WhatsAppIdentity
{
    public static function number(array $me): ?string
    {
        $numbers=[];
        foreach (['jid','id','phoneNumber'] as $field) {
            $value=$me[$field]??null;
            if (!is_string($value)) continue;
            if (preg_match('/^([1-9][0-9]{7,14})(?::[0-9]+)?@(?:c\.us|s\.whatsapp\.net)$/D',$value,$m)) $numbers[]=$m[1];
            elseif ($field==='phoneNumber' && preg_match('/^\+?([1-9][0-9]{7,14})$/D',$value,$m)) $numbers[]=$m[1];
        }
        $numbers=array_values(array_unique($numbers));
        return count($numbers)===1?$numbers[0]:null;
    }
    public static function present(?array $row): bool
    {
        if (!$row) return false;
        $me=$row['me']??null;
        if (!is_array($me)) return false;
        foreach (['id','jid','lid','phoneNumber'] as $field) if (is_string($me[$field]??null) && $me[$field]!=='') return true;
        return false;
    }
    public static function matches(array $pending, ?string $actual): bool
    {
        return $actual!==null && (($pending['method']??'qr')==='qr' && ($pending['number']??'')==='' || $actual===($pending['number']??null));
    }
}
