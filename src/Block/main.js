import { createRoot } from "@wordpress/element";
import App from "./notifier";

createRoot( document.getElementById( 'bisn_waitlist_table' ) ).render(
    <div id="wrapper__bisn_waitlist_table">
        <App />
    </div>
);