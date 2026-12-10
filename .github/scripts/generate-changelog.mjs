#!/usr/bin/env node
import { execSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

function git(cmd) {
	return execSync(cmd, { encoding: 'utf8' }).trim();
}

function parseCommits(range) {
	const raw = git(`git log --no-merges --format="%H%x09%ad%x09%s" --date=short ${range}`);
	if (!raw) return [];
	return raw.split('\n').filter(Boolean).map((line) => {
		const [hash, date, ...rest] = line.split('\t');
		return { hash: hash.slice(0, 7), date, subject: rest.join('\t').trim() };
	});
}

function bucketCommit(subject) {
	const m = subject.match(/^([a-z]+)(?:\(([^)]+)\))?(!)?:\s*(.+)$/i);
	if (!m) {
		return { group: 'Other Changes', text: subject };
	}
	const type = m[1].toLowerCase();
	const scope = m[2] ? `**${m[2]}:** ` : '';
	const text = `${scope}${m[4]}`;
	if (type === 'feat') return { group: 'Features', text };
	if (type === 'fix') return { group: 'Bug Fixes', text };
	if (type === 'style' || type === 'refactor' || type === 'perf') return { group: 'UX & Code Quality', text };
	if (type === 'ci' || type === 'chore') return { group: 'CI & Maintenance', text };
	if (type === 'docs') return { group: 'Documentation', text };
	return { group: 'Other Changes', text: `${scope}${m[4]}` };
}

function renderSection(title, commits) {
	if (!commits.length) return '';
	const order = ['Features', 'Bug Fixes', 'UX & Code Quality', 'Documentation', 'CI & Maintenance', 'Other Changes'];
	const grouped = new Map();
	for (const c of commits) {
		if (c.subject.startsWith('chore(changelog):')) continue;
		const { group, text } = bucketCommit(c.subject);
		if (!grouped.has(group)) grouped.set(group, []);
		grouped.get(group).push(`- ${text} (\`${c.hash}\`)`);
	}
	if (!grouped.size) return '';
	let out = `## ${title}\n\n`;
	for (const group of order) {
		const items = grouped.get(group);
		if (!items || !items.length) continue;
		out += `### ${group}\n\n${items.join('\n')}\n\n`;
	}
	return out;
}

const tagsRaw = git('git tag -l --sort=-creatordate');
const tags = tagsRaw ? tagsRaw.split('\n').filter(Boolean) : [];

let md = '# Changelog\n\nAll notable changes to **ACF: Dynamic User Role** are documented in this file.\n\n';

if (tags.length) {
	const latestTag = tags[0];
	const unreleased = parseCommits(`${latestTag}..HEAD`);
	md += renderSection(`Unreleased (since ${latestTag})`, unreleased);

	for (let i = 0; i < tags.length; i++) {
		const tag = tags[i];
		const prev = tags[i + 1];
		const tagDate = git(`git log -1 --format="%ad" --date=short ${tag}`);
		const range = prev ? `${prev}..${tag}` : tag;
		const commits = parseCommits(range);
		md += renderSection(`${tag} (${tagDate})`, commits);
	}
} else {
	md += renderSection('Unreleased', parseCommits('HEAD'));
}

fs.writeFileSync(path.join(process.cwd(), 'CHANGELOG.md'), md.trimEnd() + '\n');
console.log('Generated CHANGELOG.md');
