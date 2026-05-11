const Redis = require("redis");
const WebSocket = require("ws");

const redis = Redis.createClient({ url: "redis://redis:6379" });
redis.connect();

const wss = new WebSocket.Server({ port: 3000 });

console.log("WebSocket running on port 3000");

wss.on("connection", (ws) => {
  console.log("Client connected");
});

// subscribe ke redis
(async () => {
  const sub = redis.duplicate();
  await sub.connect();

  await sub.subscribe("antrian_channel", (message) => {
    console.log("Message:", message);

    wss.clients.forEach(client => {
      if(client.readyState === WebSocket.OPEN){
        client.send(message);
      }
    });
  });
})();