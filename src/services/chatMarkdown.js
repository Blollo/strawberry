import MarkdownIt from 'markdown-it';

const markdown = new MarkdownIt({ html: false, breaks: true });
markdown.renderer.rules.image = (tokens, index) => markdown.utils.escapeHtml(tokens[index].content);
markdown.validateLink = (url) => /^(https?:\/\/|mailto:)/i.test(url);

export function renderReply(text) {
  return markdown.render(text);
}
