import assert from 'node:assert/strict';
import test from 'node:test';
import { buildPlan, encodeNonAsciiHttpUrl } from './import-wp-vocabulary-submissions.mjs';

test('encodeNonAsciiHttpUrl percent-encodes unicode in http URLs only', () => {
  const raw = 'https://fides.community/app/uploads/2026/12/FIDES-catalog-media-\u2013-term.png';
  const encoded = 'https://fides.community/app/uploads/2026/12/FIDES-catalog-media-%E2%80%93-term.png';
  assert.equal(encodeNonAsciiHttpUrl(raw), encoded);
  assert.equal(encodeNonAsciiHttpUrl(encoded), encoded);
  assert.equal(encodeNonAsciiHttpUrl('A term \u2013 label'), 'A term \u2013 label');
});

test('buildPlan encodes unicode URLs on vocabulary terms', () => {
  const plan = buildPlan([
    {
      itemId: 'term:example',
      slug: 'example',
      filename: 'vocabulary-term.json',
      document: {
        termKey: 'example',
        term: {
          description: 'Example \u2013 term',
          url: 'https://fides.community/app/uploads/2026/12/FIDES-catalog-media-\u2013-term.png',
        },
      },
    },
  ], { managedSlugs: [] });
  assert.equal(plan.merge[0].term.description, 'Example \u2013 term');
  assert.equal(
    plan.merge[0].term.url,
    'https://fides.community/app/uploads/2026/12/FIDES-catalog-media-%E2%80%93-term.png',
  );
});
