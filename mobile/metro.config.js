const { getDefaultConfig } = require('expo/metro-config');
const path = require('path');

const config = getDefaultConfig(__dirname);

// Ensina o Metro a resolver o alias "@/*" → "src/*" definido no tsconfig.json.
// Sem isso, imports como `import X from '@/components/ui'` falham no bundler.
config.resolver.alias = {
  '@': path.resolve(__dirname, 'src'),
};

module.exports = config;
