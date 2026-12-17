import { randomInt } from 'node:crypto';
import { mkdir, writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';
import { parseArgs } from 'node:util';

const { values } = parseArgs({
    options: {
        series: { type: 'string', default: '3' },
        from: { type: 'string', default: '1' },
        skill: { type: 'string', default: 'both' },
    },
});

const count = Number(values.series);
const first = Number(values.from);
if (!Number.isInteger(count) || count < 1 || count > 10
    || !Number.isInteger(first) || first < 1 || first + count > 1000
    || !['both', 'reading', 'listening'].includes(values.skill)) {
    throw new Error('Use --series 1–10, --from a positive series number, and --skill reading, listening or both.');
}

const apiKey = process.env.GEMINI_API_KEY || process.env.GOOGLE_AI_API_KEY;
if (!apiKey) throw new Error('Set GEMINI_API_KEY or GOOGLE_AI_API_KEY in the local environment.');

const schema = {
    type: 'ARRAY',
    minItems: 13,
    maxItems: 13,
    items: {
        type: 'OBJECT',
        properties: {
            document: { type: 'STRING' },
            question: { type: 'STRING' },
            options: { type: 'ARRAY', minItems: 4, maxItems: 4, items: { type: 'STRING' } },
            answer: { type: 'STRING', enum: ['A', 'B', 'C', 'D'] },
            explanation: { type: 'STRING' },
        },
        required: ['document', 'question', 'options', 'answer', 'explanation'],
    },
};

const skills = {
    reading: { name: 'Compréhension écrite', part: 'lecture', duration: 60 },
    listening: { name: 'Compréhension orale', part: 'ecoute', duration: 35 },
};
const topics = [
    'logement, vie de quartier, études, bibliothèque, transports, tourisme, échanges culturels et vie associative',
    'emploi, bénévolat, services municipaux, sport, commerces, environnement, médias et vie universitaire',
    'événements culturels, mobilité, alimentation, nouvelles technologies, métiers, relations de voisinage et loisirs',
];
const outputPath = resolve('database/seeders/data');
const modelNames = [...new Set([process.env.GEMINI_MODEL, 'gemini-2.5-flash', 'gemini-3-flash-preview', 'gemini-2.5-flash-lite']
    .filter(name => name && /^gemini-[a-z0-9.-]+$/i.test(name)))];

function makePrompt(skill, number, start) {
    const audio = skill === 'listening';
    return [
        'Crée 13 questions ORIGINALES en français pour une banque privée de préparation au TCF Canada. Ne reproduis jamais de question officielle.',
        audio
            ? 'Chaque document est un texte à écouter, à une ou deux voix, pour synthèse vocale. Écris-le comme un message réellement prononcé (annonce, conversation, chronique ou entretien). Aucun support visuel, aucun renvoi à un extrait absent, pas de didascalies et écris les chiffres en toutes lettres lorsque utile à l’écoute.'
            : 'Chaque document est un texte à lire, complet et indépendant (annonce, courriel, information publique fictive, article, récit ou texte d’opinion). Pas de liens internet, de mise en page indispensable ou de document externe.',
        'Un document différent par question. Dans les situations simples, 25 à 65 mots. Dans les situations avancées, 70 à 155 mots. Les situations peuvent avoir lieu au Canada francophone, mais ne doivent exiger aucune connaissance locale.',
        'Vérifie qu’une seule des quatre options est vraie. Formule trois distracteurs crédibles, de longueur comparable, et une explication française précise s’appuyant sur le document. Les options ne doivent pas contenir de lettres, de puces, ni de labels. Indique dans answer la lettre correspondant à la position de la réponse dans options (A=1, B=2, C=3, D=4).',
        'Fais progresser le niveau : questions 1–8 A1, 9–16 A2, 17–24 B1, 25–31 B2, 32–36 C1, 37–39 C2. Au début, information explicite. Ensuite, intention, relation entre idées, reformulation, inférence puis nuance implicite.',
        'Varie les auteurs et les situations, et fais porter les questions sur le sens, jamais sur des connaissances spécialisées. Explique la bonne réponse avec une preuve du document, sans nommer la lettre ni l’index.',
        'Les thèmes possibles pour cette série sont : ' + topics[(number - 1) % topics.length] + '.',
        'Épreuve : ' + skills[skill].name + '. Série originale ' + number + '. Génère uniquement les questions ' + start + ' à ' + (start + 12) + ', dans cet ordre.',
    ].join('\n');
}

async function generateBatch(skill, number, start) {
    for (const model of modelNames) {
        for (let attempt = 0; attempt < 3; attempt++) {
            const response = await fetch('https://generativelanguage.googleapis.com/v1beta/models/' + model + ':generateContent', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'x-goog-api-key': apiKey },
                signal: AbortSignal.timeout(95000),
                body: JSON.stringify({
                    contents: [{ parts: [{ text: makePrompt(skill, number, start) }] }],
                    generationConfig: {
                        temperature: 0.75,
                        maxOutputTokens: 8192,
                        responseMimeType: 'application/json',
                        responseSchema: schema,
                    },
                }),
            });
            if (response.status === 404) break;
            if ([429, 500, 502, 503, 504].includes(response.status)) {
                if (attempt === 2) {
                    console.log('Gemini HTTP ' + response.status + ' on ' + model + '; trying the next model.');
                    break;
                }
                await delay(response.status === 429 ? 20000 * (attempt + 1) : 4000 * (attempt + 1));
                continue;
            }
            if (!response.ok) throw new Error('Gemini returned HTTP ' + response.status + '.');

            const body = await response.json();
            const raw = body.candidates?.[0]?.content?.parts?.filter(part => !part.thought).map(part => part.text ?? '').join('');
            try {
                const batch = JSON.parse(raw);
                if (Array.isArray(batch) && batch.length === 13 && batch.every(validQuestion)) {
                    return batch;
                }
            } catch {
                // Retry malformed or truncated output without recording it.
            }

            if (attempt === 2) throw new Error('Invalid practice-test response for ' + skill + ' series ' + number + ', question ' + start + '.');
        }
    }

    throw new Error('No configured Gemini model could generate ' + skill + ' series ' + number + '.');
}

function validQuestion(item) {
    return item && typeof item.document === 'string' && item.document.trim().length >= 75
        && typeof item.question === 'string' && item.question.trim().length >= 12
        && Array.isArray(item.options) && item.options.length === 4
        && item.options.every(text => typeof text === 'string' && text.trim().length > 1)
        && new Set(item.options.map(text => text.trim().toLocaleLowerCase('fr'))).size === 4
        && ['A', 'B', 'C', 'D'].includes(item.answer)
        && typeof item.explanation === 'string' && item.explanation.trim().length >= 20;
}

async function generateSeries(skill, number) {
    const slug = 'tcf-blanc-' + skills[skill].part + '-' + number;
    const file = resolve(outputPath, slug + '.json');
    const batches = [];
    for (const start of [1, 14, 27]) {
        batches.push(...await generateBatch(skill, number, start));
        console.log(slug + ': ' + batches.length + '/39 questions.');
    }
    const documents = new Set(batches.map(item => item.document.trim().toLocaleLowerCase('fr')));
    if (documents.size !== 39) throw new Error('Repeated document in ' + slug + '.');

    const labels = ['A', 'B', 'C', 'D'];
    const questions = batches.map(item => {
        const shuffled = item.options.map((option, index) => ({ text: option.trim(), correct: labels[index] === item.answer }));
        for (let index = shuffled.length - 1; index > 0; index--) {
            const other = randomInt(index + 1);
            [shuffled[index], shuffled[other]] = [shuffled[other], shuffled[index]];
        }

        return {
            prompt: item.question.trim(),
            [skill === 'listening' ? 'audio_script' : 'document']: item.document.trim(),
            options: Object.fromEntries(shuffled.map((option, index) => [labels[index], option.text])),
            answer: labels[shuffled.findIndex(option => option.correct)],
            explanation: item.explanation.trim(),
        };
    });

    await writeFile(file, JSON.stringify({
        slug,
        title: skills[skill].name + ' — Test blanc ' + number,
        skill,
        description: 'Série originale de 39 questions à choix multiple, inspirée du format du TCF Canada.',
        duration_minutes: skills[skill].duration,
        level: 'A1–C2',
        questions,
    }, null, 2) + '\n', { flag: 'wx' });
    console.log('Saved ' + slug + '.json.');
}

await mkdir(outputPath, { recursive: true });
const selected = values.skill === 'both' ? ['reading', 'listening'] : [values.skill];
const results = await Promise.allSettled(selected.map(async skill => {
    for (let number = first; number < first + count; number++) {
        await generateSeries(skill, number);
    }
}));
for (const result of results) {
    if (result.status === 'rejected') {
        console.error(result.reason.message);
        process.exitCode = 1;
    }
}
