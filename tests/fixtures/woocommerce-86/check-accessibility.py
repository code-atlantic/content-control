#!/usr/bin/env python3
"""Check denial landmarks and skip links in the rendered fixture HTML."""
import sys
from html.parser import HTMLParser


class Landmarks(HTMLParser):
    def __init__(self):
        super().__init__()
        self.stack = []
        self.ids = {}
        self.skip_targets = []
        self.main_in_canvas = False
        self.main_ancestors = set()

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if attrs.get('id'):
            self.ids[attrs['id']] = tag
        if tag == 'a' and 'skip-link' in attrs.get('class', '').split():
            self.skip_targets.append(attrs.get('href', ''))
        if tag == 'main':
            self.main_ancestors.update(identifier for _, _, identifier in self.stack if identifier)
            self.main_in_canvas = any('wp-site-blocks' in classes for _, classes, _ in self.stack)
        if tag not in {'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr'}:
            self.stack.append((tag, attrs.get('class', '').split(), attrs.get('id')))

    def handle_endtag(self, tag):
        for index in range(len(self.stack) - 1, -1, -1):
            if self.stack[index][0] == tag:
                del self.stack[index:]
                break


page = Landmarks()
with open(sys.argv[1], encoding='utf-8') as source:
    page.feed(source.read())
assert any(target.startswith('#') and (page.ids.get(target[1:]) == 'main' or target[1:] in page.main_ancestors) for target in page.skip_targets), 'skip link must target a main landmark'
if sys.argv[2] == 'twentytwentyfive':
    assert page.main_in_canvas, 'main landmark must be inside wp-site-blocks'
