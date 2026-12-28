
export class Datatable {
  constructor(config) {
    if (!config.element) {
      console.error("Element is required");
      return;
    }

    if (!config.columns?.length) {
      console.error("Columns are required");
      return;
    }
    if (typeof config.ajax !== "function") {
      console.error("AJAX callback is required");
      return;
    }

    this.config = config;
    this.page = 1;
    this.size = config.pageSize || 10;
    this.search = "";
    this.sort = "";
    this.direction = "asc";
    this.total = 0;
    this.loading = false;
    this.timer = null;

    this.render();
    this.load();
  }

  render() {
    const container = this.config.element;

    container.replaceChildren();

    // Toolbar
    const toolbar = document.createElement("div");
    toolbar.className =
      "d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3";

    const pageSize = document.createElement("select");
    pageSize.className = "form-control w-auto";

    (this.config.pageSizes || [10, 25, 50, 100]).forEach((size) => {
      const option = document.createElement("option");
      option.value = size;
      option.textContent = `${size} entries`;
      option.selected = size === this.size;
      pageSize.appendChild(option);
    });

    pageSize.addEventListener("change", () => {
      this.size = Number(pageSize.value);
      this.page = 1;
      this.load();
    });

    const searchWrapper = document.createElement("div");
    searchWrapper.className = "ms-auto";

    const search = document.createElement("input");
    search.type = "search";
    search.className = "form-control";
    search.placeholder = "Search...";
    search.value = this.search;

    search.addEventListener("input", () => {
      this.search = search.value;
      this.page = 1;

      clearTimeout(this.timer);
      this.timer = setTimeout(() => this.load(), 350);
    });

    searchWrapper.appendChild(search);

    toolbar.appendChild(pageSize);
    toolbar.appendChild(searchWrapper);

    // Table
    const wrapper = document.createElement("div");
    wrapper.className = "table-responsive";

    this.table = document.createElement("table");
    this.table.classList.add("table", "table-bordered");

    this.thead = document.createElement("thead");
    this.tbody = document.createElement("tbody");

    this.table.append(this.thead, this.tbody);
    wrapper.appendChild(this.table);

    // Footer
    this.footer = document.createElement("div");
    this.footer.className =
      "d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3";

    this.info = document.createElement("div");
    this.info.className = "text-body-secondary small";

    this.pagination = document.createElement("nav");
    this.pagination.setAttribute("aria-label", "Table pagination");

    this.footer.append(this.info, this.pagination);

    container.append(toolbar, wrapper, this.footer);

    this.drawHeader();
  }

  drawHeader() {
    this.thead.replaceChildren();

    const tr = document.createElement("tr");

    this.config.columns.forEach((column, index) => {
      const th = document.createElement("th");
      th.textContent = column.title;

      const sortable =
        this.config.sortable !== false &&
        column.sortable !== false &&
        Boolean(column.data);

      if (sortable) {
        th.classList.add("user-select-none");
        th.style.cursor = "pointer";

        const indicator =
          this.sort === column.data
            ? this.direction === "asc" ? " ▲" : " ▼"
            : "";

        th.textContent += indicator;

        th.addEventListener("click", () => {
          if (this.sort === column.data) {
            this.direction =
              this.direction === "asc" ? "desc" : "asc";
          } else {
            this.sort = column.data;
            this.direction = "asc";
          }

          this.page = 1;
          this.drawHeader();
          this.load();
        });
      }

      if (column.className) {
        th.className = column.className;
      }

      tr.appendChild(th);
    });

    this.thead.appendChild(tr);
  }

  async load() {
    if (this.loading) {
      this.pendingLoad = true;
      return;
    }

    this.loading = true;
    this.pendingLoad = false;

    this.tbody.innerHTML = `
      <tr>
        <td colspan="${this.config.columns.length}"
            class="text-center py-4">
          Loading...
        </td>
      </tr>
    `;

    try {
      const params = {
        page: this.page,
        size: this.size,
        search: this.search,
        sort: this.sort,
        direction: this.direction
      };

      const response = await this.config.ajax(params);

      // Expected response: { data: [], total: 100 }
      this.data = response.data || [];
      this.total = Number(response.filtered ?? response.total ?? 0);

      const lastPage = Math.max(1, Math.ceil(this.total / this.size));

      if (this.page > lastPage) {
        this.page = lastPage;
        this.loading = false;
        return this.load();
      }

      this.drawRows();
      this.drawPagination();
    } catch (error) {
      console.error("Datatable AJAX error:", error);

      this.tbody.innerHTML = `
        <tr>
          <td colspan="${this.config.columns.length}"
              class="text-center text-danger py-4">
            Unable to load data.
          </td>
        </tr>
      `;

      this.info.textContent = "Failed to load records";
      this.pagination.replaceChildren();
    } finally {
      this.loading = false;

      if (this.pendingLoad) {
        this.pendingLoad = false;
        this.load();
      }
    }
  }

  drawRows() {
    this.tbody.replaceChildren();

    if (!this.data.length) {
      const tr = document.createElement("tr");
      const td = document.createElement("td");

      td.colSpan = this.config.columns.length;
      td.className = "text-center py-4 text-body-secondary";
      td.textContent = this.config.emptyMessage || "No records found.";

      tr.appendChild(td);
      this.tbody.appendChild(tr);
      this.info.textContent = "Showing 0 entries";
      return;
    }

    this.data.forEach((row) => {
      const tr = document.createElement("tr");

      this.config.columns.forEach((column) => {
        const td = document.createElement("td");

        if (column.className) {
          td.className = column.className;
        }

        const value = column.data
          ? column.data.split(".").reduce((obj, key) => obj?.[key], row)
          : "";

        if (typeof column.render === "function") {
          const result = column.render(row, value);

          if (result instanceof Node) {
            td.appendChild(result);
          } else {
            // Custom renderers return HTML strings.
            td.innerHTML = result ?? "";
          }
        } else {
          // Plain data is rendered safely as text.
          td.textContent = value ?? "";
        }

        tr.appendChild(td);
      });

      this.config.createdRow?.(tr, row);
      this.tbody.appendChild(tr);
    });

    const start = (this.page - 1) * this.size + 1;
    const end = Math.min(this.page * this.size, this.total);

    this.info.textContent =
      `Showing ${start} to ${end} of ${this.total} entries`;
  }

  drawPagination() {
    this.pagination.replaceChildren();

    const totalPages = Math.ceil(this.total / this.size);

    if (totalPages <= 1) return;

    const ul = document.createElement("ul");
    ul.className = "pagination mb-0";

    const addButton = (label, page, disabled = false, active = false) => {
      const li = document.createElement("li");
      li.className = `page-item${disabled ? " disabled" : ""}${active ? " active" : ""}`;

      const button = document.createElement("button");
      button.type = "button";
      button.className = "page-link";
      button.textContent = label;
      button.disabled = disabled;

      button.addEventListener("click", () => {
        if (page === this.page || disabled) return;

        this.page = page;
        this.load();
      });

      li.appendChild(button);
      ul.appendChild(li);
    };

    addButton("Previous", this.page - 1, this.page === 1);

    const start = Math.max(1, this.page - 2);
    const end = Math.min(totalPages, this.page + 2);

    if (start > 1) {
      addButton("1", 1);
      if (start > 2) {
        const li = document.createElement("li");
        li.className = "page-item disabled";
        li.innerHTML = '<span class="page-link">…</span>';
        ul.appendChild(li);
      }
    }

    for (let i = start; i <= end; i++) {
      addButton(String(i), i, false, i === this.page);
    }

    if (end < totalPages) {
      if (end < totalPages - 1) {
        const li = document.createElement("li");
        li.className = "page-item disabled";
        li.innerHTML = '<span class="page-link">…</span>';
        ul.appendChild(li);
      }
      addButton(String(totalPages), totalPages);
    }

    addButton("Next", this.page + 1, this.page === totalPages);

    this.pagination.appendChild(ul);
  }

  refresh() {
    this.load();
  }
}
