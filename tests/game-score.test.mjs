import test from 'node:test';
import assert from 'node:assert/strict';
import { finalScore } from '../resources/js/game-score.js';

test('reads final points, zeros and percentages', () => {
    assert.deepEqual(finalScore('Final score: 8 / 10', 96), {score:8,max_score:10});
    assert.deepEqual(finalScore('النتيجة النهائية ٠ من ١٠', 91), {score:0,max_score:10});
    assert.deepEqual(finalScore('Game over. Your score: 85%', 95), {score:85,max_score:100});
});

test('ignores partial, ambiguous and invalid readings', () => {
    for (const text of ['Question 3 / 8','Your score: 3/10','Results 4/10 6/10','Game over 18/10',
        'Final score 4/0','Results 6/10 85%','Results 3.5/10','Final score -3/10','Results Level 1/10']) {
        assert.equal(finalScore(text, 97), null, text);
    }
    assert.equal(finalScore('Final score 7/8', 52), null);
});
