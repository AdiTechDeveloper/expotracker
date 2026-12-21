<?php

namespace App\Services\Ocr;

use App\Support\Phone;
use Illuminate\Support\Str;

/**
 * Turns the raw OCR text of a business card into lead fields.
 * Heuristic, line based; every field is optional and the user reviews the result.
 */
class VisitingCardParser
{
    private const DESIGNATIONS = [
        'managing director', 'joint managing director', 'executive director', 'director', 'general manager', 'manager',
        'ceo', 'cto', 'cfo', 'coo', 'cmo', 'chief', 'founder', 'co-founder', 'cofounder', 'proprietor', 'proprietress',
        'partner', 'engineer', 'executive', 'head', 'president', 'vice president', 'vp', 'owner', 'chairman',
        'chairperson', 'consultant', 'officer', 'supervisor', 'architect', 'designer', 'specialist', 'analyst',
        'coordinator', 'co-ordinator', 'representative', 'accountant', 'associate', 'admin', 'administrator', 'sales',
        'marketing', 'business development', 'purchase', 'procurement', 'technician', 'trainee', 'intern', 'md',
        'gm', 'agm', 'dgm', 'secretary', 'treasurer', 'advisor', 'adviser', 'developer', 'leader', 'team lead',
    ];

    private const COMPANY_WORDS = [
        'pvt', 'private', 'ltd', 'limited', 'llp', 'inc', 'corp', 'corporation', 'industries', 'industry', 'enterprises',
        'enterprise', 'solutions', 'technologies', 'technology', 'tech', 'traders', 'trading', 'exports', 'export',
        'impex', 'international', 'group', 'systems', 'associates', 'company', 'co.', 'agencies', 'agency',
        'manufacturing', 'manufacturers', 'works', 'pharma', 'pharmaceuticals', 'chemicals', 'infra', 'infrastructure',
        'constructions', 'construction', 'builders', 'developers', 'motors', 'foods', 'textiles', 'labs',
        'laboratories', 'services', 'consultants', 'consultancy', 'studio', 'overseas', 'udyog', 'polymers',
        'plastics', 'engineering', 'electricals', 'electronics', 'automation', 'machinery', 'machines', 'steel',
        'metals', 'packaging', 'logistics', 'ventures', 'global', 'healthcare', 'hospital', 'clinic', 'store',
        'stores', 'mart', 'distributors', 'suppliers', 'products', 'innovations', 'software', 'infotech', 'media',
        'agro', 'agri', 'gmbh', 'plc', 'llc', 'bv', '& co', '& sons', 'and sons', 'brothers', 'bros',
    ];

    private const ADDRESS_WORDS = [
        'road', 'rd', 'street', 'st.', 'nagar', 'plot', 'floor', 'flr', 'building', 'bldg', 'complex', 'estate', 'gidc',
        'midc', 'sector', 'near', 'opp', 'opp.', 'behind', 'society', 'soc', 'lane', 'marg', 'area', 'highway', 'park',
        'phase', 'chowk', 'tower', 'industrial', 'village', 'taluka', 'tal.', 'dist', 'district', 'cross', 'block',
        'shop', 'unit', 'office no', 'office', 'house', 'apartment', 'apt', 'avenue', 'ave', 'circle', 'bazar',
        'bazaar', 'market', 'plaza', 'mall', 'colony', 'post', 'p.o.', 'survey', 's.no', 'gali', 'wing', 'india',
    ];

    private const CITIES = [
        'Ahmedabad', 'Surat', 'Vadodara', 'Baroda', 'Rajkot', 'Gandhinagar', 'Bhavnagar', 'Jamnagar', 'Anand', 'Vapi',
        'Ankleshwar', 'Bharuch', 'Mehsana', 'Morbi', 'Mumbai', 'Navi Mumbai', 'Thane', 'Pune', 'Nagpur', 'Nashik',
        'Aurangabad', 'Delhi', 'New Delhi', 'Noida', 'Greater Noida', 'Gurgaon', 'Gurugram', 'Faridabad', 'Ghaziabad',
        'Bengaluru', 'Bangalore', 'Chennai', 'Hyderabad', 'Secunderabad', 'Kolkata', 'Howrah', 'Jaipur', 'Jodhpur',
        'Udaipur', 'Kota', 'Indore', 'Bhopal', 'Lucknow', 'Kanpur', 'Varanasi', 'Agra', 'Chandigarh', 'Mohali',
        'Ludhiana', 'Amritsar', 'Jalandhar', 'Coimbatore', 'Madurai', 'Kochi', 'Cochin', 'Trivandrum',
        'Thiruvananthapuram', 'Visakhapatnam', 'Vijayawada', 'Patna', 'Ranchi', 'Raipur', 'Bhubaneswar', 'Goa',
        'Panaji', 'Dehradun', 'Guwahati', 'Mysuru', 'Mysore', 'Hubli', 'Mangalore', 'Silvassa', 'Daman',
        'Dubai', 'Abu Dhabi', 'Sharjah', 'Singapore', 'London',
    ];

    /** @return array{name: ?string, designation: ?string, company_name: ?string, mobile: ?string, email: ?string, website: ?string, address: ?string, city: ?string} */
    public function parse(string $text): array
    {
        $lines = collect(preg_split('/\R/u', $text) ?: [])
            ->map(fn ($l) => trim(preg_replace('/\s+/u', ' ', $l), " \t|•·*_"))
            ->filter(fn ($l) => $l !== '')
            ->values();

        $email = $this->email($text);
        $website = $this->website($text, $email);
        [$mobile, $phoneLines] = $this->mobile($lines->all());

        $used = [];
        foreach ($lines as $i => $line) {
            if (($email && str_contains(mb_strtolower($line), $email))
                || ($website && str_contains(mb_strtolower($line), $this->bareDomain($website)))
                || in_array($i, $phoneLines, true)
                || preg_match('/^(e-?mail|email|web|website|www)\b/i', $line)) {
                $used[$i] = true;
            }
        }

        [$address, $addressLines] = $this->address($lines->all(), $used);
        foreach ($addressLines as $i) {
            $used[$i] = true;
        }
        $city = $this->city($address ?? $text);

        $company = null;
        $designation = null;
        $name = null;

        // Company: a line with a legal/business suffix.
        foreach ($lines as $i => $line) {
            if (! isset($used[$i]) && $this->hasWord($line, self::COMPANY_WORDS) && ! preg_match('/\d{4,}/', $line)) {
                $company = $line;
                $used[$i] = true;
                break;
            }
        }

        // Name + designation (they often share a line: "Rajesh Patel - Director").
        foreach ($lines as $i => $line) {
            if (isset($used[$i])) {
                continue;
            }
            $parts = preg_split('/\s+[-–|,]\s+|\s*\|\s*|,\s*/u', $line) ?: [$line];
            if (count($parts) > 1 && $this->hasWord($parts[1], self::DESIGNATIONS) && $this->looksLikeName($parts[0])) {
                $name ??= $this->cleanName($parts[0]);
                $designation ??= trim(implode(', ', array_slice($parts, 1)));
                $used[$i] = true;
                continue;
            }
            if ($designation === null && $this->hasWord($line, self::DESIGNATIONS)) {
                $designation = $line;
                $designationLine = $i;
                $used[$i] = true;
            }
        }

        // The person's name is usually printed right above (or below) the designation.
        if ($name === null && isset($designationLine)) {
            foreach ([$designationLine - 1, $designationLine + 1] as $i) {
                if (isset($lines[$i]) && ! isset($used[$i]) && $this->looksLikeName($lines[$i])) {
                    $name = $this->cleanName($lines[$i]);
                    $used[$i] = true;
                    break;
                }
            }
        }

        if ($name === null) {
            foreach ($lines as $i => $line) {
                if (! isset($used[$i]) && $this->looksLikeName($line)) {
                    $name = $this->cleanName($line);
                    $used[$i] = true;
                    break;
                }
            }
        }

        // No suffix found: fall back to a prominent remaining line (often ALL CAPS).
        if ($company === null) {
            foreach ($lines as $i => $line) {
                if (! isset($used[$i]) && mb_strlen($line) >= 3 && ! preg_match('/\d/', $line) && mb_strtoupper($line) === $line) {
                    $company = $line;
                    $used[$i] = true;
                    break;
                }
            }
        }

        return [
            'name' => $name !== null && mb_strtoupper($name) === $name ? Str::title(mb_strtolower($name)) : $name,
            'designation' => $designation ? Str::limit($designation, 100, '') : null,
            'company_name' => $company ? Str::limit($company, 150, '') : null,
            'mobile' => $mobile,
            'email' => $email,
            'website' => $website,
            'address' => $address ? Str::limit($address, 500, '') : null,
            'city' => $city,
        ];
    }

    private function email(string $text): ?string
    {
        // OCR often turns "@" into " @ " or "(at)".
        $text = preg_replace('/\s*(\(at\)|\[at\])\s*/i', '@', $text);
        $text = preg_replace('/\s*@\s*/', '@', $text);

        return preg_match('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i', $text, $m) ? mb_strtolower(rtrim($m[0], '.')) : null;
    }

    private function website(string $text, ?string $email): ?string
    {
        // Remove email addresses first so their domain is not mistaken for a website.
        $text = preg_replace('/\s*(\(at\)|\[at\])\s*/i', '@', $text);
        $text = preg_replace('/[a-z0-9._%+\-]*\s*@\s*[a-z0-9.\-]+\.[a-z]{2,}/i', ' ', $text);

        $tlds = 'com|in|co\.in|net|org|org\.in|net\.in|biz|info|io|co|ae|uk|us|tech|store|online|global|world|industries';
        if (! preg_match_all('#(?<![\w.@])((?:https?://)?(?:www\.)?[a-z0-9][a-z0-9\-]*(?:\.[a-z0-9\-]+)*\.(?:'.$tlds.'))(?:/[^\s]*)?\b#i', $text, $m)) {
            return null;
        }

        // Prefer an explicit www./http(s):// address.
        $best = collect($m[1])->sortByDesc(fn ($u) => (int) (bool) preg_match('#^(https?://|www\.)#i', $u))->first();
        if (! $best) {
            return null;
        }

        return preg_match('#^https?://#i', $best) ? mb_strtolower($best) : 'https://'.mb_strtolower($best);
    }

    private function bareDomain(string $url): string
    {
        return preg_replace('#^(https?://)?(www\.)?#i', '', mb_strtolower(rtrim($url, '/')));
    }

    /**
     * Prefer a mobile number (and lines labelled M/Mob/Cell/WhatsApp) over landlines and fax.
     *
     * @param  list<string>  $lines
     * @return array{0: ?string, 1: list<int>}
     */
    private function mobile(array $lines): array
    {
        $found = [];
        $phoneLines = [];

        foreach ($lines as $i => $line) {
            if (! preg_match_all('/(?:\+|00)?\d[\d\s().\-]{6,}\d/', $line, $m)) {
                continue;
            }
            $isFax = (bool) preg_match('/\bfax\b/i', $line);
            $labelMobile = (bool) preg_match('/\b(m|mob|mobile|cell|cel|whatsapp|wa|hp)\b\.?/i', $line);
            $labelLandline = (bool) preg_match('/\b(t|tel|ph|phone|off|office|landline|o)\b\.?/i', $line);

            foreach ($m[0] as $raw) {
                if (preg_match('/^\d{6}$/', preg_replace('/\D/', '', $raw))) {
                    continue; // a pincode, not a phone
                }
                $e164 = Phone::normalize($raw);
                if (! $e164) {
                    continue;
                }
                $phoneLines[] = $i;
                $score = (Phone::isMobile($e164) ? 10 : 0) + ($labelMobile ? 5 : 0) - ($labelLandline ? 3 : 0) - ($isFax ? 20 : 0);
                $found[] = ['number' => $e164, 'score' => $score, 'order' => count($found)];
            }
        }

        usort($found, fn ($a, $b) => [$b['score'], $a['order']] <=> [$a['score'], $b['order']]);

        return [$found[0]['number'] ?? null, array_values(array_unique($phoneLines))];
    }

    /**
     * @param  list<string>  $lines
     * @param  array<int, bool>  $used
     * @return array{0: ?string, 1: list<int>}
     */
    private function address(array $lines, array $used): array
    {
        $hits = [];
        foreach ($lines as $i => $line) {
            if (isset($used[$i])) {
                continue;
            }
            $hasPin = (bool) preg_match('/\b\d{3}\s?\d{3}\b/', $line);
            if ($hasPin || $this->hasWord($line, self::ADDRESS_WORDS) || preg_match('/^(add|addr|address)\b/i', $line)) {
                $hits[] = $i;
            }
        }
        if ($hits === []) {
            return [null, []];
        }

        // Take the first block of consecutive address lines.
        $block = [$hits[0]];
        foreach (array_slice($hits, 1) as $i) {
            if ($i === end($block) + 1) {
                $block[] = $i;
            }
        }

        $text = collect($block)->map(fn ($i) => preg_replace('/^(add|addr|address)\s*[:.\-]?\s*/i', '', $lines[$i]))->implode(', ');

        return [trim($text, ' ,'), $block];
    }

    private function city(string $text): ?string
    {
        foreach (self::CITIES as $city) {
            if (preg_match('/\b'.preg_quote($city, '/').'\b/i', $text)) {
                return $city;
            }
        }
        // "Something - 380015" -> "Something"
        if (preg_match('/([A-Za-z][A-Za-z ]{2,30})\s*[-,]?\s*\d{3}\s?\d{3}\b/', $text, $m)) {
            $words = preg_split('/[\s,]+/', trim($m[1]));

            return Str::title((string) end($words)) ?: null;
        }

        return null;
    }

    /** @param  list<string>  $words */
    private function hasWord(string $line, array $words): bool
    {
        $lower = ' '.mb_strtolower($line).' ';
        foreach ($words as $w) {
            if (preg_match('/(?<![a-z])'.preg_quote($w, '/').'(?![a-z])/u', $lower)) {
                return true;
            }
        }

        return false;
    }

    private function looksLikeName(string $line, bool $strict = false): bool
    {
        $clean = $this->cleanName($line);
        if ($clean === '' || preg_match('/[\d@:\/]/', $clean) || $this->hasWord($clean, self::COMPANY_WORDS)) {
            return false;
        }
        if (! $strict && $this->hasWord($clean, self::DESIGNATIONS)) {
            return false;
        }
        $words = preg_split('/\s+/', $clean);

        return count($words) >= 2 && count($words) <= 4 && preg_match('/^[\p{L} .\'-]+$/u', $clean) === 1;
    }

    private function cleanName(string $line): string
    {
        $line = preg_replace('/^(mr|mrs|ms|miss|shri|smt|er|ca|adv)\.?\s+/i', '', trim($line));

        return trim((string) $line, " ,.-");
    }
}
