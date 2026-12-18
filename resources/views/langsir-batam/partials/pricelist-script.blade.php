<script>
    const langsirTariffs = @json($tarifLangsirBatam ?? []);

    function resolveLangsirTariff(dari, ke, size, status, ob, gudangTujuan = '') {
        const normalize = value => String(value ?? '').trim().toUpperCase();
        dari = normalize(dari);
        ke = normalize(ke);
        size = normalize(size).replace(/\s+/g, '');
        if (/^\d+$/.test(size)) size += 'FT';
        status = normalize(status);
        gudangTujuan = normalize(gudangTujuan);
        const matches = langsirTariffs.filter(tariff => {
            if (tariff.mode !== (ob ? 'OB' : 'RUTE') || ![size, '*'].includes(tariff.size) || ![status, '*'].includes(tariff.status_kontainer)) return false;
            if (ob) return true;
            if (tariff.dari === '*') return [dari, ke, gudangTujuan].includes(tariff.ke);
            return (tariff.dari === dari && tariff.ke === ke) || (tariff.dari === ke && tariff.ke === dari);
        });
        const score = tariff => (tariff.dari === '*' && tariff.ke === gudangTujuan ? 8 : 0) + (tariff.dari !== '*' ? 4 : 0) + (tariff.size !== '*' ? 2 : 0) + (tariff.status_kontainer !== '*' ? 1 : 0);
        matches.sort((a, b) => score(b) - score(a));
        return matches.length ? Number(matches[0].tarif) : null;
    }
</script>
