            <div class="dokumen-pph-percent-wrapper hidden">
                <label for="dokumen-pph-percent-${sectionIndex}" class="block text-sm font-medium text-gray-700 mb-1">PPh (%)</label>
                <input type="number" id="dokumen-pph-percent-${sectionIndex}" name="dokumen_sections[${sectionIndex}][pph_percent]"
                       class="dokumen-pph-percent w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500"
                       min="0" max="100" step="0.01" value="${initialPphPercent}" ${initialPphPercent !== '' ? 'required' : ''} disabled>
            </div>
