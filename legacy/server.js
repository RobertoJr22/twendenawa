import { Server } from "socket.io";
import { createServer } from "http";
import { createHmac, timingSafeEqual } from "crypto";

// Lê o .env do Laravel (Node 20.12+), para partilhar o SOCKET_SECRET
try {
    process.loadEnvFile(".env");
} catch {
    // sem .env: usa só as variáveis de ambiente já definidas
}

const SEGREDO = process.env.SOCKET_SECRET;
if (!SEGREDO) {
    console.error("SOCKET_SECRET não está definido. Define-o no .env (o mesmo que o Laravel usa).");
    process.exit(1);
}

const PORTA = Number(process.env.SOCKET_PORT || 6001);
const ORIGENS = (process.env.SOCKET_CORS_ORIGIN || process.env.APP_URL || "http://localhost")
    .split(",")
    .map((o) => o.trim())
    .filter(Boolean);

/**
 * Verifica o token emitido por App\Support\SocketToken.
 * Devolve o payload ({ u, ouvir, publicar, exp }) ou null se for inválido.
 */
function verificarToken(token) {
    if (typeof token !== "string") return null;
    const partes = token.split(".");
    if (partes.length !== 2) return null;
    const [corpo, assinatura] = partes;

    const esperada = createHmac("sha256", SEGREDO).update(corpo).digest();
    const recebida = Buffer.from(assinatura, "base64url");
    if (recebida.length !== esperada.length || !timingSafeEqual(recebida, esperada)) return null;

    let payload;
    try {
        payload = JSON.parse(Buffer.from(corpo, "base64url").toString("utf8"));
    } catch {
        return null;
    }
    if (!payload || typeof payload.exp !== "number" || payload.exp * 1000 < Date.now()) return null;
    if (!Array.isArray(payload.ouvir)) payload.ouvir = [];
    return payload;
}

const httpServer = createServer();
const io = new Server(httpServer, {
    cors: { origin: ORIGENS },
});

// Só aceita ligações com um token válido do Laravel
io.use((socket, next) => {
    const payload = verificarToken(socket.handshake.auth?.token);
    if (!payload) return next(new Error("nao_autorizado"));
    socket.data.auth = payload;
    next();
});

io.on("connection", (socket) => {
    const { u, ouvir, publicar } = socket.data.auth;
    console.log(`🧠 Cliente conectado: ${socket.id} (utilizador ${u})`);

    // Estudante/encarregado entra na sala do motorista — só se o token o permitir
    socket.on("entrarSala", (motoristaId) => {
        const id = Number(motoristaId);
        if (!ouvir.includes(id)) {
            console.warn(`⛔ Utilizador ${u} tentou entrar na sala motorista_${motoristaId} sem permissão`);
            socket.emit("erro", "sem_permissao");
            return;
        }
        socket.join(`motorista_${id}`);
        console.log(`🔔 Utilizador ${u} entrou na sala motorista_${id}`);
    });

    // Motorista envia localização — o motorista vem do token, não da mensagem
    socket.on("localizacao", (data) => {
        if (!publicar) {
            console.warn(`⛔ Utilizador ${u} tentou enviar localização sem ser motorista`);
            return;
        }
        const latitude = Number(data?.latitude);
        const longitude = Number(data?.longitude);
        if (!Number.isFinite(latitude) || !Number.isFinite(longitude)
            || Math.abs(latitude) > 90 || Math.abs(longitude) > 180) {
            return;
        }
        const viagem_id = data?.viagem_id ? Number(data.viagem_id) || null : null;

        io.to(`motorista_${publicar}`).emit("atualizacao-localizacao", {
            latitude,
            longitude,
            viagem_id,
        });
    });

    socket.on("disconnect", () => {
        console.log(`❌ Cliente desconectado: ${socket.id}`);
    });
});

httpServer.listen(PORTA, () => {
    console.log(`🚀 Servidor WebSocket a correr na porta ${PORTA} (origens: ${ORIGENS.join(", ")})`);
});
