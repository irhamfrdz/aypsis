    function filterLabuhTambatPricelist(pricelist, vendorName, lokasi, kapal) {
        const normalizeKapal = name => (name || '').trim().toUpperCase()
            .replace(/^KM(?:\.\s*|\s+)/, '')
            .replace(/\s+/g, ' ');
        const selectedKapal = normalizeKapal(kapal);

        return pricelist.filter(item => {
            const pricelistKapal = normalizeKapal(item.nama_kapal);

            return item.nama_agen === vendorName &&
                (!lokasi || item.lokasi === lokasi) &&
                (vendorName === 'ABQORI PRIMA MANDIRI' || !selectedKapal ||
                    pricelistKapal === selectedKapal || pricelistKapal === 'SEMUA KAPAL' || !item.nama_kapal);
        });
    }
