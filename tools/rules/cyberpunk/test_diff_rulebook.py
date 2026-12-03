#!/usr/bin/env python3
"""Le relevé de deux révisions : une règle renumérotée n'est ni retirée ni ajoutée.

    python3 -m unittest discover -s tools/rules/cyberpunk -p 'test_*.py'
"""
import os
import sys
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

diff_rulebook = __import__('diff-rulebook')

OLD = '\n'.join([
    '## 11 TERMS',
    '11.5.1 “Draw” is a game action in which you move the top card of your deck to your hand.',
    '11.8.3 Effects that reduce the amount you pay cannot reduce the amount below 1.',
    '11.9 An effect that says to “Sell” does count as a player’s Main phase action.',
    '1.14.1 The first card you cannot draw counts as drawing from an empty deck. See Draw.',
    '5.8.2.1 When you sell a card, it enters the Eddies area face-down and ready.',
    '11.9.1.1 When you sell a card, it enters the Eddies area face-down and ready. See Eddies Area.',
    '5.8.4 You may Sell as many cards you want through card effects.',
])
NEW = '\n'.join([
    '## 11 TERMS',
    '11.8.1 “Draw” is a game action in which you move the top card of your deck to your hand.',
    '11.11.3 Effects that reduce the amount you pay cannot reduce the amount below 1 €$.',
    '11.9 An effect that says to “Sell” does not count as a player’s Main phase action.',
    '1.14.1 The first card you cannot draw counts as drawing from an empty deck. See 11.8 Draw.',
    '11.12.1.1 When you sell a card, it enters the Eddies area face-down and ready. See 5.8 Eddies Area.',
    '11.16.1 “Top-deck” is a game action.',
])


class CompareTest(unittest.TestCase):

    @classmethod
    def setUpClass(cls):
        cls.report = diff_rulebook.compare(diff_rulebook.rules(OLD), diff_rulebook.rules(NEW))

    def test_the_same_text_under_another_number_is_renumbered(self):
        self.assertIn('11.5.1', [row[0] for row in self.report['moved']])

    def test_of_two_old_duplicates_the_one_closest_with_its_reference_is_the_ancestor(self):
        self.assertIn(('11.9.1.1', '11.12.1.1'), [(row[0], row[1]) for row in self.report['moved']])
        self.assertIn('5.8.2.1', [row[0] for row in self.report['removed']])

    def test_a_close_text_under_another_number_is_renumbered_and_reworded(self):
        self.assertEqual([('11.8.3', '11.11.3')],
                         [(row[0], row[1]) for row in self.report['moved_reworded']])

    def test_a_reference_that_gains_its_number_is_a_reference_change(self):
        self.assertEqual(['1.14.1'], [row[0] for row in self.report['reference']])

    def test_a_text_that_changes_under_its_number_is_a_text_change(self):
        self.assertEqual(['11.9'], [row[0] for row in self.report['text']])

    def test_what_is_left_is_added_or_removed(self):
        self.assertEqual(['11.16.1'], [row[0] for row in self.report['added']])
        self.assertEqual(['5.8.2.1', '5.8.4'], [row[0] for row in self.report['removed']])


if __name__ == '__main__':
    unittest.main(verbosity=2)
