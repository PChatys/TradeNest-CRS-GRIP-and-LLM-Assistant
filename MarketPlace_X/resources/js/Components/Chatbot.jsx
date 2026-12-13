import React, { useState, useRef, useEffect } from "react";
import "../../css/Chatbot.css";

// 1. Podkomponent do pobierania i wyświetlania kafelka produktu
const ChatProductCard = ({ productId }) => {
  const [product, setProduct] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const fetchProduct = async () => {
      try {
        const response = await fetch(`/api/products/${productId}`);
        if (response.ok) {
          const data = await response.json();
          // Dopasowanie do struktury zwracanej przez Laravela
          setProduct(data.data || data);
        }
      } catch (error) {
        console.error("Błąd pobierania produktu w czacie:", error);
      } finally {
        setLoading(false);
      }
    };
    fetchProduct();
  }, [productId]);

  if (loading)
    return <div className="chat-product-loading">Ładowanie produktu...</div>;
  if (!product) return null;

  const imagePath =
    product.image_product && product.image_product.length > 0
      ? product.image_product[0].path
      : "/images/placeholder.webp";

  return (
    <a
      href={`/produkt/${product.name.replace(/\s+/g, "-")}/${product.id || product.product_id}`}
      className="chat-product-card"
      target="_blank"
      rel="noopener noreferrer"
    >
      <img src={imagePath} alt={product.name} className="chat-product-img" />
      <div className="chat-product-info">
        <span className="chat-product-name">{product.name}</span>
        <span className="chat-product-price">{product.price} zł</span>
      </div>
    </a>
  );
};

// 2. Parser wiadomości (oddziela tekst od kafelków produktów)
const MessageContent = ({ text }) => {
  // Dzielimy tekst, szukając znacznika [PRODUKT:ID]
  const parts = text.split(/(\[PRODUKT:\d+\])/g);

  return (
    <div>
      {parts.map((part, index) => {
        const match = part.match(/\[PRODUKT:(\d+)\]/);
        if (match) {
          // Zastępujemy znacznik naszym podkomponentem Reacta
          return <ChatProductCard key={index} productId={match[1]} />;
        }

        // Zwykły tekst renderujemy jak dotychczas
        const regex = /\[(.*?)\]\((.*?)\)/g;
        let htmlText = part.replace(
          regex,
          '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>',
        );
        htmlText = htmlText.replace(/\n/g, "<br />");
        return (
          <span key={index} dangerouslySetInnerHTML={{ __html: htmlText }} />
        );
      })}
    </div>
  );
};

// 3. Główny komponent (Twoja logika pozostała bez zmian)
export default function Chatbot({ userId }) {
  const [isOpen, setIsOpen] = useState(false);
  const [messages, setMessages] = useState([]);
  const [input, setInput] = useState("");
  const [isLoading, setIsLoading] = useState(false);
  const messagesEndRef = useRef(null);

  const toggleChat = () => setIsOpen(!isOpen);

  const scrollToBottom = () => {
    messagesEndRef.current?.scrollIntoView({ behavior: "smooth" });
  };

  useEffect(() => {
    scrollToBottom();
  }, [messages]);

  const sendMessage = async () => {
    if (!input.trim()) return;

    const userMsg = { role: "user", content: input };
    setMessages((prev) => [...prev, userMsg]);
    setInput("");
    setIsLoading(true);

    try {
      const response = await fetch("http://10.114.15.201:5000/api/chat", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          message: userMsg.content,
          user_id: userId || "guest",
        }),
      });

      const data = await response.json();

      if (data.reply) {
        setMessages((prev) => [...prev, { role: "bot", content: data.reply }]);
      } else {
        setMessages((prev) => [
          ...prev,
          { role: "bot", content: "Wystąpił błąd po stronie serwera." },
        ]);
      }
    } catch (error) {
      setMessages((prev) => [
        ...prev,
        { role: "bot", content: "Nie udało się połączyć z asystentem." },
      ]);
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <div className="chatbot-container">
      {isOpen && (
        <div className="chatbot-window">
          <div className="chatbot-header">
            <h3>Wirtualny Asystent</h3>
            <button onClick={toggleChat} className="chatbot-close">
              ✕
            </button>
          </div>
          <div className="chatbot-messages">
            {messages.length === 0 && (
              <div className="chatbot-message bot">
                <p>
                  Cześć! W czym mogę Ci dzisiaj pomóc? Szukasz konkretnego
                  produktu lub chcesz sprawdzić zamówienie?
                </p>
              </div>
            )}
            {messages.map((msg, index) => (
              <div key={index} className={`chatbot-message ${msg.role}`}>
                {/* Używamy naszego nowego parsera! */}
                <MessageContent text={msg.content} />
              </div>
            ))}
            {isLoading && (
              <div className="chatbot-message bot">
                <p className="loading-dots">Trwa pisanie...</p>
              </div>
            )}
            <div ref={messagesEndRef} />
          </div>
          <div className="chatbot-input">
            <input
              type="text"
              value={input}
              onChange={(e) => setInput(e.target.value)}
              onKeyDown={(e) => e.key === "Enter" && sendMessage()}
              placeholder="Napisz wiadomość..."
            />
            <button onClick={sendMessage}>Wyślij</button>
          </div>
        </div>
      )}
      <button className="chatbot-toggle-btn" onClick={toggleChat}></button>
    </div>
  );
}
