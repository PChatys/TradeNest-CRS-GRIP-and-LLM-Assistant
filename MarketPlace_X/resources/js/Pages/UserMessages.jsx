import React, { useEffect, useState } from "react";
import axios from "axios";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import { faCircleUser } from "@fortawesome/free-solid-svg-icons";
import Navbar from "@/Components/Navbar";
import ProductsNav from "@/Components/ProductsNav";
import Footer from "@/Components/Footer";
import Loading from "@/Components/Loading";
import MessageItem from "@/Components/MessageItem";
import MyShopNavbar from "@/Components/MyShopNavbar";
import "../../css/UserMessages.css";

const UserMessages = ({ auth }) => {
    const [messages, setMessages] = useState([]);
    const [loading, setLoading] = useState(true); // Initial loading state for the entire component
    const [loadingMessages, setLoadingMessages] = useState(false); // Loading state for specific recipient's messages
    const [error, setError] = useState(null);
    const [recipients, setRecipients] = useState([]);
    const [selectedRecipient, setSelectedRecipient] = useState(null);
    const [messageContent, setMessageContent] = useState("");

    const fetchMessages = async () => {
        if (!auth.user?.id) return;
        try {
            setLoading(true);
            const response = await axios.get(
                `/api/messages/show_chat_by_user_id/${auth.user.id}`
            );

            // Check if the response indicates no conversations
            if (response.data.success === false) {
                setMessages([]);
                setRecipients([]);
                setError("Brak konwersacji dla dannego użytkownika!"); // Set an error message
                return; // Exit the function early
            }

            // Check if the response is an array and set messages
            if (Array.isArray(response.data)) {
                setMessages(response.data);

                // Use a Map to track unique recipients
                const uniqueRecipientsMap = new Map();

                response.data.forEach((message) => {
                    const recipient =
                        message.message_sender_id.id === auth.user.id
                            ? message.message_reciver_id
                            : message.message_sender_id;

                    // Extract content from the last square brackets
                    const match = message.content.match(/\[([^\]]+)\]$/); // Match the last square brackets
                    const messageContent = match ? match[1] : message.content; // Use the content inside the last [] or fallback to the full content

                    // Check if the recipient is not already added to the map
                    if (!uniqueRecipientsMap.has(recipient.id)) {
                        uniqueRecipientsMap.set(recipient.id, {
                            ...recipient,
                            lastMessage: messageContent, // Set the extracted message content
                            lastMessageTime: message.date_time_of_send,
                        });
                    } else {
                        // Update the last message and time if this message is more recent
                        const existingRecipient = uniqueRecipientsMap.get(
                            recipient.id
                        );
                        if (
                            new Date(message.date_time_of_send) >
                            new Date(existingRecipient.lastMessageTime)
                        ) {
                            uniqueRecipientsMap.set(recipient.id, {
                                ...existingRecipient,
                                lastMessage: messageContent, // Update with the new message content
                                lastMessageTime: message.date_time_of_send,
                            });
                        }
                    }
                });

                // Convert the Map back to an array of unique recipients
                setRecipients(Array.from(uniqueRecipientsMap.values()));
            } else {
                setMessages([]);
                setRecipients([]);
                setError("Wystąpił błąd podczas ładowania wiadomości.");
            }
        } catch (error) {
            console.error("Error fetching messages:", error);

            setMessages([]);
            setRecipients([]);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchMessages();
    }, []);

    const handleRecipientClick = async (recipient) => {
        setSelectedRecipient(null); // Clear previously selected recipient
        setLoadingMessages(true); // Set loading state for recipient's messages

        setSelectedRecipient(recipient);
        setLoadingMessages(false); // Messages loaded
    };

    // Check if messages are from the same day
    const isSameDay = (date1, date2) => {
        const d1 = new Date(date1);
        const d2 = new Date(date2);
        return (
            d1.getFullYear() === d2.getFullYear() &&
            d1.getMonth() === d2.getMonth() &&
            d1.getDate() === d2.getDate()
        );
    };

    const timeElapsed = (timestamp) => {
        const now = new Date();
        const messageTime = new Date(timestamp);
        const difference = Math.floor((now - messageTime) / 1000); // Difference in seconds

        if (difference < 60) return `${difference} sekundy temu`;
        if (difference < 3600)
            return `${Math.floor(difference / 60)} minuty temu`;
        if (difference < 86400)
            return `${Math.floor(difference / 3600)} godziny temu`;
        return `${Math.floor(difference / 86400)} dni temu`;
    };

    const handleCategoryChange = (categoryType, categoryId, categoryName) => {
        if (categoryId && categoryName) {
            sessionStorage.setItem(
                "selectedCategory",
                JSON.stringify({ categoryType, categoryId, categoryName })
            );
            window.location.href = `/produkty/${categoryName}`;
        } else {
            window.location.href = `/produkty`;
        }
    };

    const handleSendMessage = async () => {
        if (!selectedRecipient || !messageContent.trim()) {
            return; // Do not send if no recipient is selected or message is empty
        }

        const subject = `[Default]-[]-[]`; // Set the subject with the recipient's ID
        const fullMessage = `${subject}-[${messageContent.trim()}]`;

        try {
            await axios.post("/api/messages/add", {
                sender_id: auth.user.id,
                reciver_id: selectedRecipient.id,
                content: fullMessage,
            });

            // Optionally, you can refetch messages after sending
            fetchMessages();
            setMessageContent(""); // Clear the message input after sending
        } catch (error) {
            console.error("Error sending message:", error);
        }
    };

    // Filter messages for the selected recipient
    const filteredMessages = selectedRecipient
        ? messages
              .filter(
                  (message) =>
                      message.sender_id === selectedRecipient.id ||
                      message.reciver_id === selectedRecipient.id
              )
              .reverse() // Reverse the order of messages
        : [];

    if (loading) {
        return (
            <>
                <Navbar user={auth.user} />
                <ProductsNav onCategoryChange={handleCategoryChange} />
                <MyShopNavbar type="messages" />
                <div className="user-messages-container">
                    <h1>Wiadomości</h1>
                    <div className="user-messages">
                        <div className="messages-layout">
                            <div className="recipients-list">
                                <Loading />
                            </div>
                        </div>
                    </div>
                </div>

                <Footer />
            </>
        );
    }

    if (error) {
        return (
            <>
                <Navbar user={auth.user} />
                <ProductsNav onCategoryChange={handleCategoryChange} />
                <MyShopNavbar type="messages" />
                <p>{error}</p>
                <Footer />
            </>
        );
    }

    return (
        <>
            <Navbar user={auth.user} />

            {!auth.user ? (
                <ProductsNav onCategoryChange={handleCategoryChange} />
            ) : (
                auth.user.type !== 2 && (
                    <ProductsNav onCategoryChange={handleCategoryChange} />
                )
            )}
            <MyShopNavbar type="messages" />
            <div className="user-messages-container">
                <h1>Wiadomości</h1>
                <div className="user-messages">
                    <div className="messages-layout">
                        <div className="recipients-list">
                            {recipients.length === 0 ? (
                                <p>Brak konwersacji</p>
                            ) : (
                                recipients.map((recipient) => (
                                    <div
                                        key={recipient.id}
                                        className={`recipient-item ${
                                            selectedRecipient &&
                                            selectedRecipient.id ===
                                                recipient.id
                                                ? "recipient-item-selected"
                                                : ""
                                        }`}
                                        onClick={() =>
                                            handleRecipientClick(recipient)
                                        }
                                    >
                                        <div className="left">
                                            <FontAwesomeIcon
                                                icon={faCircleUser}
                                            />
                                        </div>
                                        <div className="right">
                                            <div>
                                                {recipient.lastMessage.slice(
                                                    0,
                                                    30
                                                )}
                                                ...{" "}
                                            </div>
                                            <div className="recipient-item-info">
                                                {recipient.email}
                                                <span className="time-elapsed">
                                                    {timeElapsed(
                                                        recipient.lastMessageTime
                                                    )}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                        <div className="chat-area">
                            {loadingMessages ? (
                                <Loading />
                            ) : filteredMessages.length === 0 ? (
                                <p>
                                    Wybierz odbiorcę, aby zobaczyć wiadomości.
                                </p>
                            ) : (
                                <>
                                    <div className="messages-container">
                                        {filteredMessages.map(
                                            (message, index) => {
                                                // Check if it's the first message or a different day than the previous message
                                                const isDifferentDay =
                                                    index === 0 ||
                                                    !isSameDay(
                                                        message.date_time_of_send,
                                                        filteredMessages[
                                                            index + 1
                                                        ]?.date_time_of_send
                                                    );
                                                return (
                                                    <div
                                                        key={message.message_id}
                                                    >
                                                        {isDifferentDay && (
                                                            <div className="message-date">
                                                                {new Date(
                                                                    message.date_time_of_send
                                                                ).toLocaleDateString()}
                                                            </div>
                                                        )}
                                                        <MessageItem
                                                            userId={
                                                                auth.user.id
                                                            }
                                                            message={message}
                                                        />
                                                    </div>
                                                );
                                            }
                                        )}
                                    </div>
                                    <div className="message-input-area">
                                        <textarea
                                            placeholder="Napisz wiadomość..."
                                            value={messageContent}
                                            onChange={(e) =>
                                                setMessageContent(
                                                    e.target.value
                                                )
                                            }
                                        />
                                        <button
                                            className="send-button"
                                            onClick={handleSendMessage}
                                        >
                                            Wyślij
                                        </button>
                                    </div>
                                </>
                            )}
                        </div>
                    </div>
                </div>
            </div>
            <Footer />
        </>
    );
};

export default UserMessages;
