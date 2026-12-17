<?php
namespace App\Services;

final class CertificateQr
{
    private static function mul(int $a,int $b): int
    {
        $v=0;
        while($b){if($b&1)$v^=$a;$b>>=1;$a<<=1;if($a&256)$a^=285;}
        return $v;
    }
    private static function ecc(array $data,int $degree): array
    {
        $g=[1];$a=1;
        for($i=0;$i<$degree;$i++){
            $next=array_fill(0,count($g)+1,0);
            foreach($g as $j=>$v){$next[$j]^=$v;$next[$j+1]^=self::mul($v,$a);}
            $g=$next;$a=self::mul($a,2);
        }
        $r=array_merge($data,array_fill(0,$degree,0));
        for($i=0;$i<count($data);$i++){
            $v=$r[$i];foreach($g as $j=>$c)$r[$i+$j]^=self::mul($v,$c);
        }
        return array_slice($r,-$degree);
    }
    public static function matrix(string $value): array
    {
        if(strlen($value)>192 || $value==='')throw new \RuntimeException('URL QR kosong atau melebihi 192 byte.');
        $versions=[
            8=>[86,26,[14,14,14,14,15,15],[6,24,42],0x85bc],
            9=>[100,24,[12,12,12,12,13,13,13,13],[6,26,46],0x9a99],
            10=>[122,28,[15,15,15,15,15,15,16,16],[6,28,50],0xa4d3],
            11=>[140,24,[12,12,12,13,13,13,13,13,13,13,13],[6,30,54],0xbbf6],
            12=>[158,28,[14,14,14,14,14,14,14,15,15,15,15],[6,32,58],0xc762],
            13=>[180,22,[11,11,11,11,11,11,11,11,11,11,11,11,12,12,12,12],[6,34,62],0xd847],
            14=>[197,24,[12,12,12,12,12,12,12,12,12,12,12,13,13,13,13,13],[6,26,46,66],0xe60d],
        ];
        foreach($versions as $version=>[$capacity,$degree,$sizes,$positions,$versionBits]){
            $countBits=$version<10?8:16;
            if(4+$countBits+strlen($value)*8<=$capacity*8)break;
        }
        $bits='0100'.str_pad(decbin(strlen($value)),$countBits,'0',STR_PAD_LEFT);
        foreach(str_split($value) as $c)$bits.=str_pad(decbin(ord($c)),8,'0',STR_PAD_LEFT);
        $bits.=str_repeat('0',min(4,$capacity*8-strlen($bits)));
        $bits.=str_repeat('0',(8-strlen($bits)%8)%8);
        $data=array_map('bindec',str_split($bits,8));
        for($i=0;count($data)<$capacity;$i++)$data[]=$i%2===0?236:17;
        $blocks=[];$checks=[];$offset=0;
        foreach($sizes as $size){$block=array_slice($data,$offset,$size);$offset+=$size;$blocks[]=$block;$checks[]=self::ecc($block,$degree);}
        $words=[];
        for($i=0;$i<max($sizes);$i++)foreach($blocks as $block)if(isset($block[$i]))$words[]=$block[$i];
        for($i=0;$i<$degree;$i++)foreach($checks as $check)$words[]=$check[$i];
        $stream='';foreach($words as $v)$stream.=str_pad(decbin($v),8,'0',STR_PAD_LEFT);
        $n=17+4*$version;$m=array_fill(0,$n,array_fill(0,$n,null));
        foreach([[0,0],[0,$n-7],[$n-7,0]] as [$r,$c])for($y=-1;$y<=7;$y++)for($x=-1;$x<=7;$x++){
            if($r+$y<0||$r+$y>=$n||$c+$x<0||$c+$x>=$n)continue;
            $m[$r+$y][$c+$x]=(($y>=0&&$y<=6&&($x===0||$x===6))||($x>=0&&$x<=6&&($y===0||$y===6))||($y>=2&&$y<=4&&$x>=2&&$x<=4));
        }
        foreach($positions as $r)foreach($positions as $c){
            if($m[$r][$c]!==null)continue;
            for($y=-2;$y<=2;$y++)for($x=-2;$x<=2;$x++)$m[$r+$y][$c+$x]=max(abs($x),abs($y))===2||($x===0&&$y===0);
        }
        for($i=8;$i<$n-8;$i++){if($m[$i][6]===null)$m[$i][6]=$i%2===0;if($m[6][$i]===null)$m[6][$i]=$i%2===0;}
        $f=0x1689;
        for($i=0;$i<18;$i++){ $bit=(bool)(($versionBits>>$i)&1);$m[intdiv($i,3)][$i%3+$n-11]=$bit;$m[$i%3+$n-11][intdiv($i,3)]=$bit; }
        for($i=0;$i<15;$i++){
            $bit=(bool)(($f>>$i)&1);$m[$i<6?$i:($i<8?$i+1:$n-15+$i)][8]=$bit;
            $m[8][$i<8?$n-$i-1:($i===8?7:14-$i)]=$bit;
        }
        $m[$n-8][8]=true;$idx=0;$up=true;
        for($c=$n-1;$c>0;$c-=2){if($c===6)$c--;for($i=0;$i<$n;$i++){
            $r=$up?$n-1-$i:$i;
            foreach([$c,$c-1] as $x)if($m[$r][$x]===null){$dark=($stream[$idx++]??'0')==='1';$m[$r][$x]=$dark!== (($r+$x)%2===0);}
        }$up=!$up;}
        return $m;
    }
}


