const app = require('./app.json').expo;

module.exports = () => {
  if (process.env.PGMS_ALLOW_CLEARTEXT_DEV !== 'true') {
    return app;
  }

  return {
    ...app,
    android: {
      ...app.android,
      usesCleartextTraffic: true,
    },
    ios: {
      ...app.ios,
      infoPlist: {
        ...app.ios?.infoPlist,
        NSAppTransportSecurity: {
          NSAllowsArbitraryLoads: true,
        },
      },
    },
  };
};
